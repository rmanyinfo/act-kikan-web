<?php

declare(strict_types=1);

namespace App\Http\Controllers\Seikyu;

use App\Exceptions\KikanMessageException;
use App\Http\Controllers\Controller;
use App\Repositories\Seikyu\No026SeikyuTaishoRepository;
use App\Services\Common\CellReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\Response;

/**
 * No.26 請求対象検索（現行 Act.Seikyu.SeikyuTaisho の FormSeikyuTaisho）
 *
 *   検索：基準日・担当者・市負担・ゼロ円精算 で予約共通を読み、予約ごとに
 *     ・請求状態：その予約の請求の種類を「・」でつないだもの（現行 btnSearch_Click のループ）
 *     ・次回請求種類：最後の請求と予約共通から決める（現行 FuncJikaiSeikyuSyuruiGet2。No.23 のものとは精算の向きが違う古い版）
 *   ゼロ円精算のときは、精算の請求がある予約を外す。絞込（全て・３割・７割・全額・精算・エラー）は画面で（現行 DataView.RowFilter）
 *   Excel 出力：テンプレート「請求対象検索結果.xlsx」（シート 検索結果）。1 ページ 47 行（現行の数え方のまま）
 *
 * 現行は予約 1 件ごとに請求・予約共通を読んでいた。Web版はまとめて読む（結果は同じ）。
 * 2026-12-04 古屋さん依頼「お金：No.25・26 検索」
 */
class No026SeikyuTaishoController extends Controller
{
    private const T = '請求対象検索';

    /** 現行 FuncSeisyuDataAdd で足していた請求種類（m_code SEISYU の後ろに 還付・確認書未発行・なし・エラー） */
    private const SEISYU_ADD = ['K' => '還付', 'M' => '確認書未発行', 'N' => 'なし', 'E' => 'エラー'];

    public function __construct(private readonly No026SeikyuTaishoRepository $repo)
    {
    }

    /** 担当者のコンボ（現行 SetComboBoxData：空の行＋「コード : 名前」） */
    public function init(): JsonResponse
    {
        return response()->json([
            'tanto' => array_map(fn ($r) => ['cd' => (string) $r['cd'], 'name' => (string) ($r['nihong'] ?? '')], $this->repo->codeList('OPECD')),
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $v = $request->validate([
            'kijyun' => ['required', 'integer'], 'tanto' => ['nullable', 'string', 'max:10'], 'sftn' => ['boolean'], 'zero' => ['boolean'],
        ]);
        $sftn = (bool) ($v['sftn'] ?? false);
        $zero = (bool) ($v['zero'] ?? false);
        if ($zero) {
            $sftn = false; // 現行：ゼロ円精算にすると市負担は外れて押せない
        }
        $tantoStr = trim((string) ($v['tanto'] ?? ''));
        // 現行 CInt(Val(値))：頭の数字だけ読む
        $tanto = $tantoStr === '' ? null : (int) (preg_match('/^\s*-?\d+/', $tantoStr, $m) ? $m[0] : 0);
        $rows = $this->repo->search((int) $v['kijyun'], $tanto, $sftn, $zero);

        $keys = [];
        foreach ($rows as $r) {
            $keys[(int) $r['予約番号']] = true;
        }
        $seikyu = [];
        foreach ($this->repo->seikyuByYoyaku(array_keys($keys)) as $s) {
            $seikyu[(int) $s['snendo'] * 100000 + (int) $s['srenbn']][] = $s;
        }
        $kyotu = [];
        foreach ($this->repo->kyotuByYoyaku(array_keys($keys)) as $k) {
            $kyotu[(int) $k['ynendo'] * 100000 + (int) $k['yrenbn']] = $k;
        }
        $names = [];
        foreach ($this->repo->codeList('SEISYU') as $c) {
            $names[(string) $c['cd']] = (string) ($c['nihong'] ?? '');
        }
        $names += self::SEISYU_ADD;

        $out = [];
        foreach ($rows as $r) {
            $key = (int) $r['予約番号'];
            $list = $seikyu[$key] ?? [];
            $state = self::seikyuState($list, $zero);
            if ($state === 'ゼロ円精算') {
                continue; // 現行 row.Delete()
            }
            $jikai = self::jikai($kyotu[$key] ?? null, $list === [] ? null : $list[count($list) - 1]);
            $row = [
                '予約番号' => (string) $r['予約番号'], '催物名' => $r['催物名'], '使用開始日' => $r['使用開始日'], '使用終了日' => $r['使用終了日'],
                '顧客名称漢字' => $r['顧客名称漢字'], '請求状態' => $state,
                // 名前が見つからなければ空（現行 If(res, nm.nihong, "")）。決められなければ「エラー」
                '次回請求種類' => $jikai === '' ? self::SEISYU_ADD['E'] : ($names[$jikai] ?? ''),
                '使用料金' => $r['使用料金'], '請求済額' => $r['請求済額'], '市負担額' => $r['市負担額'], '入金済額' => $r['入金済額'], '担当者' => $r['担当者'],
            ];
            if ($sftn) {
                // 現行：市負担の SQL は 6 列目が「請求種類」という名前なので、一覧の最後に列が足される
                $row['請求種類'] = $r['請求種類'];
            }
            $out[] = $row;
        }
        if ($out === []) {
            throw new KikanMessageException(self::T, '対象データがありません。');
        }

        return response()->json(['rows' => $out, 'sftn' => $sftn]);
    }

    /**
     * 請求状態（現行 btnSearch_Click の For Each drow）。請求枝番の順に種類をつなぐ。
     *   現行のまま：重なりを見るのは半角の「3割」「7割」だが、足すのは全角の「３割」「７割」なので、3割・7割は重なっても何度も出る
     *   ゼロ円精算のときは、精算の請求があれば「ゼロ円精算」（その予約は一覧から外す）
     *
     * @param list<array<string, mixed>> $list
     */
    public static function seikyuState(array $list, bool $zero): string
    {
        $str = '';
        $cnt = 0;
        foreach ($list as $s) {
            $seisyu = trim((string) $s['seisyu']);
            if ($zero && $seisyu === 'S') {
                return 'ゼロ円精算';
            }
            [$look, $add] = match ($seisyu) {
                '3' => ['3割', '３割'], '7' => ['7割', '７割'], 'Z' => ['全額', '全額'], 'S' => ['精算', '精算'], 'C' => ['市負担', '市負担'],
                default => [null, null],
            };
            if ($look !== null && ! str_contains($str, $look)) {
                $str .= ($cnt !== 0 ? '・' : '') . $add;
            }
            $cnt++;
        }

        return $str;
    }

    /**
     * 次回請求種類（No.26 の FuncJikaiSeikyuSyuruiGet2）。決められなければ ''
     *   No.23 の同じ名前の関数は 2017-08-09 に精算の向きを直しているが、No.26 は直す前のまま（現行のまま。確認事項 60）：
     *   請求が精算のとき（請求の合計使用料 − 予約共通の合計使用料）が 正→精算・0→なし・負→還付
     *
     * @param array<string, mixed>|null $k 予約共通（無ければ null）
     * @param array<string, mixed>|null $s 最後の請求（請求枝番の一番大きいもの。無ければ null）
     */
    public static function jikai(?array $k, ?array $s): string
    {
        $seisyu = $s === null ? '' : trim((string) $s['seisyu']);
        $kounou = (int) ($k['kounou'] ?? 0);
        $tekiflg = (int) ($k['tekiflg'] ?? 0);
        // 予約段階は文字で比べる（現行 String の >= "4"）
        if (strcmp(trim((string) ($k['dankai'] ?? '')), '4') < 0) {
            return 'M';
        }
        if ($seisyu === 'S') {
            $value = (int) ($s['gokeir'] ?? 0) - (int) ($k['gokeir'] ?? 0);

            return $value > 0 ? 'S' : ($value === 0 ? 'N' : 'K');
        }
        $saiji = (string) (int) ($k['saiji'] ?? 0);
        if ($saiji === '1' || $saiji === '2') {
            if ($tekiflg === 0) {
                if ($kounou === 0) {
                    return match ($seisyu) { '3' => '7', '7' => 'S', default => '3' };
                }

                return 'S';
            }

            return match ($seisyu) { '3', '7' => 'C', 'C' => 'S', default => 'C' };
        }
        if (in_array($saiji, ['3', '4', '5'], true)) {
            if ($tekiflg === 0) {
                if ($kounou === 0) {
                    return $seisyu === 'Z' ? 'S' : 'Z';
                }

                return 'S';
            }
            if ($kounou === 0) {
                return match ($seisyu) { 'Z' => 'C', 'C' => 'S', default => 'C' };
            }

            return match ($seisyu) { '3' => 'C', 'C' => 'S', default => 'C' };
        }

        return '';
    }

    /**
     * 請求対象 Excel 出力（現行 FuncExcelCreate）。画面に出ている行（絞込・並べ替えの後）を受け取って書く
     *   1 ページは「**予約番号」の行から 47 行（現行 MAX_ROW 46 で、0〜46 まで書いてから改ページ）。総ページ数は 46 行で数える（現行のまま）
     */
    public function excel(Request $request): Response
    {
        $v = $request->validate([
            'kijyun' => ['required', 'integer'], 'siborikomi' => ['required', 'string', 'max:10'],
            'rows' => ['required', 'array', 'min:1'], 'rows.*' => ['array'],
        ]);
        $kij = \DateTimeImmutable::createFromFormat('!Ymd', sprintf('%08d', (int) $v['kijyun']));
        $x = new CellReport(resource_path('templates/Seikyu/請求対象検索結果.xlsx'));
        $max = 46;
        $n = count($v['rows']);
        $pageMax = intdiv($n, $max) + ($n % $max === 0 ? 0 : 1);
        $page = 1;
        $cnt = 0;
        $title = true;
        $now = (new \DateTimeImmutable())->format('Y/n/j');
        $ymd = static function (mixed $val): string {
            $s = (string) (int) $val;

            return strlen($s) >= 8 ? substr($s, 0, 4) . '/' . substr($s, 4, 2) . '/' . substr($s, 6, 2) : '';
        };
        $num = static fn (mixed $val) => $val === null || $val === '' ? null : (int) $val;
        foreach ($v['rows'] as $r) {
            if ($title) {
                $x->pageStart('検索結果');
                $x->text('**基準日', $kij ? $kij->format('Y年n月j日') : '');
                $x->text('**絞込', (string) $v['siborikomi']);
                $x->text('**頁数総頁数', $page . '/' . $pageMax);
                $x->text('**出力年月日', $now);
                $cnt = 0;
                $title = false;
            }
            $x->text('**予約番号', (string) ($r['予約番号'] ?? ''), 0, $cnt);
            $x->text('**催物名', (string) ($r['催物名'] ?? ''), 0, $cnt);
            $x->text('**開始日', $ymd($r['使用開始日'] ?? 0), 0, $cnt);
            $x->text('**終了日', $ymd($r['使用終了日'] ?? 0), 0, $cnt);
            $x->text('**顧客名', (string) ($r['顧客名称漢字'] ?? ''), 0, $cnt);
            $x->text('**請求済種類', (string) ($r['請求状態'] ?? ''), 0, $cnt);
            $x->text('**次回請求種類', (string) ($r['次回請求種類'] ?? ''), 0, $cnt);
            $x->cell('**使用料金', $num($r['使用料金'] ?? null), 0, $cnt);
            $x->cell('**請求済額', $num($r['請求済額'] ?? null), 0, $cnt);
            $x->cell('**市負担額', $num($r['市負担額'] ?? null), 0, $cnt);
            $x->cell('**入金済額', $num($r['入金済額'] ?? null), 0, $cnt);
            $x->text('**担当者', (string) ($r['担当者'] ?? ''), 0, $cnt);
            if ($cnt < $max) {
                $cnt++;
            } else {
                $x->pageEnd();
                $page++;
                $title = true;
            }
        }
        $book = $x->finish();

        return response()->streamDownload(fn () => (new Xlsx($book))->save('php://output'), '請求対象検索結果.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
