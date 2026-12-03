<?php

declare(strict_types=1);

namespace App\Http\Controllers\Kingaku;

use App\Exceptions\DbException;
use App\Exceptions\KikanMessageException;
use App\Http\Controllers\Controller;
use App\Repositories\Common\WriteDisabledException;
use App\Repositories\Kingaku\No030ShunyuKakuteiRepository;
use App\Services\Common\ReportService;
use App\Services\Kingaku\No030Print;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Html;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\Response;

/**
 * No.30 収入確定（現行 Act.Kakutei.ShunyuKakutei の FormShunyuKakutei）
 *
 *   GET  /api/kingaku/no030/init      処理状況（RightUpDisp：最新収入確定済日・確定未処理・確定取消中）
 *   GET  /api/kingaku/no030/list      対象を表示（btnRead_Click → CheckMishoriKonzai・ReadShori）。読み直し（konzai=0）にも使う
 *   POST /api/kingaku/no030/check     収入チェック表（PrintCheckReport → 表示中の予約を処理中に）
 *   POST /api/kingaku/no030/kakutei   収入確定する（btnKakutei_Click → f_seikyuDAO.SyunyuKakutei。収入再確定の異動情報も）
 *   POST /api/kingaku/no030/torikesi  確定取消する（btnCancel_Click）
 *   POST /api/kingaku/no030/nikkei    収入日計表（btnShunyuNikkeiReport_Click）
 *   POST /api/kingaku/no030/csv       収入日計表のあとの CSV（現行 PrintNikkei の中で書く CSV）
 *
 * Web版で変えたところ（docs/画面/No029_030_入金確定・収入確定.md・確認事項 62）：
 *   ・条件はすべてバインド
 *   ・確定（異動情報まで）・取消・処理中にするのは、それぞれ1つのトランザクション（現行は1行ずつ／別々）
 *   ・収入日計表のあとの CSV は、決めたフォルダ（ini）に置く代わりにダウンロード
 *
 * 2026-12-04 古屋さん依頼「お金：No.30 収入確定」
 */
class No030ShunyuKakuteiController extends Controller
{
    private const T = '収入確定';

    /** 数の列（DB から文字で返る型でも数にそろえる） */
    private const NUM = ['請求済使用料', '施設使用料', '雑収入', '使用料合計', '前受金', '未収金', '使用料差額', '市負担金額', '確定処理フラグ', '確定処理日',
        '入金確定済フラグ', '預り金残高', '市負担抜き施設使用料', '市負担抜き使用料合計', '市負担抜き未収金', 'SS料', '入金', '精算', '合計'];

    public function __construct(
        private readonly No030ShunyuKakuteiRepository $repo,
        private readonly No030Print $print,
        private readonly ReportService $report,
    ) {
    }

    /** 現行 RightUpDisp */
    public function init(): JsonResponse
    {
        return response()->json($this->status());
    }

    /** 現行 btnRead_Click（konzai=1）／ReadShori だけ（konzai=0：確定・取消・チェック表のあとの読み直し） */
    public function list(Request $request): JsonResponse
    {
        $v = $request->validate([
            'kak0' => ['required', 'boolean'], 'kak1' => ['required', 'boolean'], 'kak2' => ['required', 'boolean'], 'kak3' => ['required', 'boolean'],
            'date' => ['required', 'integer'], 'konzai' => ['required', 'boolean'],
        ]);
        if (! $v['kak0'] && ! $v['kak1'] && ! $v['kak2'] && ! $v['kak3']) {
            throw new KikanMessageException(self::T, '状態チェックボックスは必ず1箇所はチェックしてください');
        }
        $date = (int) $v['date'];
        $messages = [];
        if ($v['konzai']) {
            // 現行 CheckMishoriKonzai：処理前・処理中の件数を見る。現行は同じ名前のパラメータを2回足すため、
            // 2回目も最初の値（処理前）で数える → 「処理前が1件でもあれば」出る（そのまま）
            $k1 = $this->repo->konzaiCount($date, 0);
            $k2 = $this->repo->konzaiCount($date, 0);
            if ($k1 > 0 && $k2 > 0) {
                $messages[] = ['title' => self::T, 'message' => '未処理と処理中データが混在しています'];
            }
        }
        $r = $this->readShori($v, $date);
        $r['messages'] = [...$messages, ...$r['messages']];

        return response()->json($r);
    }

    /** 現行 btnShunyuCheckReport_Click：チェック表を出し、表示中の予約を処理中にする（出力様式でキャンセルしても処理中にするのは現行どおり） */
    public function check(Request $request): Response
    {
        $v = $request->validate(['rows' => ['present', 'array'], 'format' => ['required', 'in:html,xlsx,none']]);
        $rows = array_map([self::class, 'norm'], $v['rows']);
        $book = null;
        if ($v['format'] !== 'none' && $rows !== []) {
            $book = $this->print->check($rows, (string) $request->session()->get('login_name', ''));
        }
        try {
            $this->repo->tx(DbException::UPDATE, function () use ($rows) {
                foreach ($rows as $r) {
                    [$yn, $yr] = self::yoyakuNo($r);
                    $this->repo->updateShori($yn, $yr);
                }
            });
        } catch (WriteDisabledException) {
            // 閲覧用：処理中にはしない
        }
        if ($book === null) {
            return response()->json(['ok' => true]);
        }

        return $this->output($book, $v['format'], '使用料収入チェック表.xlsx');
    }

    /** 現行 btnKakutei_Click（確かめのメッセージは画面で出す） */
    public function kakutei(Request $request): JsonResponse
    {
        $v = $request->validate(['date' => ['required', 'integer'], 'sai' => ['required', 'boolean']]);
        $date = (int) $v['date'];
        // 現行 KakCHK：表示中に確定取消の行がある、またはその日にもう確定済がある → 収入再確定
        $sai = $v['sai'] || $this->repo->kakuteiExists($date);
        $miseisan = false;
        try {
            $this->repo->tx(DbException::UPDATE, function () use ($date, $sai, &$miseisan) {
                // 現行 SyunyuKakutei：未精算があればメッセージを出して 7 を返すが、確定の更新はそのまま行ってコミットする（現行どおり）
                $miseisan = $this->repo->miseisanCount($date) > 0;
                $this->repo->kakutei($date);
                $this->repo->saiKakutei($date);
                // 現行：7 が返ると異動情報は書かずに終わる
                if (! $miseisan && $sai) {
                    $this->repo->idojyohouskInsert([
                        'entymd' => (int) date('Ymd'), 'enttim' => (int) date('His'), 'title' => '収入再確定', 'kakymd' => $date, 'sumi' => 0,
                    ]);
                }
            });
        } catch (DbException) {
            throw new KikanMessageException(self::T, '収入確定できませんでした');
        }
        if ($miseisan) {
            throw new KikanMessageException('エラー', '未精算データが混在しています');
        }

        return response()->json($this->status());
    }

    /** 現行 btnCancel_Click */
    public function torikesi(Request $request): JsonResponse
    {
        $v = $request->validate(['nos' => ['present', 'array'], 'nos.*' => ['string']]);
        try {
            $this->repo->tx(DbException::UPDATE, function () use ($v) {
                foreach ($v['nos'] as $no) {
                    [$yn, $yr] = self::yoyakuNo(['予約番号' => $no]);
                    $this->repo->torikesi($yn, $yr);
                }
            });
        } catch (DbException) {
            throw new KikanMessageException(self::T, '確定取消しできませんでした');
        }

        return response()->json($this->status());
    }

    /** 現行 btnShunyuNikkeiReport_Click（その他使用料日計表は画面の利用終了日で読む） */
    public function nikkei(Request $request): Response
    {
        $v = $request->validate(['rows' => ['present', 'array'], 'shori' => ['required', 'integer'], 'format' => ['required', 'in:html,xlsx']]);
        if ($v['rows'] === []) {
            throw new KikanMessageException(self::T, '確定済のデータが存在しません');
        }
        $rows = array_map([self::class, 'norm'], $v['rows']);
        $bessi1 = [];
        foreach (No030Print::nikkeiRows($rows) as $r) {
            if ((string) ($r['顧客名'] ?? '') === '別紙のとおり') {
                $bessi1 = array_map([self::class, 'norm'], $this->repo->readBessi1(self::slash((int) $v['shori'])));
                break;
            }
        }
        $book = $this->print->nikkei($rows, $bessi1, (string) $request->session()->get('login_name', ''));

        return $this->output($book, $v['format'], '収入日計表.xlsx');
    }

    /** 収入日計表のあとの CSV（現行は「利用終了日_syunyu_日時.csv」を ini のフォルダに保存。Web版はダウンロード） */
    public function csv(Request $request): Response
    {
        $v = $request->validate(['rows' => ['present', 'array'], 'shori' => ['required', 'integer']]);
        $rows = array_map([self::class, 'norm'], $v['rows']);

        return $this->report->csvPlainResponse($this->print->csv($rows), sprintf('%08d', (int) $v['shori']) . '_syunyu_' . date('YmdHis'));
    }

    // ================= 内部 =================

    /** @return array{nkymd:int,mikakutei:list<int>,torikesi:list<int>} */
    private function status(): array
    {
        $nk = $this->repo->endymdMax();

        return ['nkymd' => $nk, 'mikakutei' => $this->repo->mikakuteiDays($nk), 'torikesi' => $this->repo->torikesiDays()];
    }

    /**
     * 現行 ReadShori：読んで、薄い赤の行と警告を決める。ok は「収入確定する・確定取消する」を押せるか
     *
     * @param array<string, mixed> $v
     * @return array{rows:list<array<string,mixed>>,pink:list<int>,ok:bool,messages:list<array{title:string,message:string}>}
     */
    private function readShori(array $v, int $date): array
    {
        $parts = [];
        $p = [];
        foreach ([0, 1, 2, 3] as $k) {
            if ($v['kak' . $k]) {
                $parts[] = " ( 確定処理フラグ = {$k} AND 利用終了日 = :d{$k} ) ";
                $p['d' . $k] = self::slash($date);
            }
        }
        $rows = array_map([self::class, 'norm'], $this->repo->readKakutei(implode(' OR ', $parts), $p,
            '顧客種別 DESC, 予約番号, 利用終了日, 請求種類 DESC, 顧客種別 '));
        $s = fn ($r, $k) => No030Print::str($r[$k] ?? null);
        $pink = [];
        $f = ['mi' => false, 'sa' => false, 'az' => false, 'ny' => false, 'ss' => false];
        $ssMsg = [];
        foreach ($rows as $i => $r) {
            $on = false;
            if ($s($r, '請求種類') !== 'S') {
                $on = $f['mi'] = true;
            }
            if ($s($r, '使用料差額') !== '0') {
                $on = $f['sa'] = true;
            }
            if ($s($r, '預り金残高') !== '0' && $s($r, '預り金残高') !== '') {
                $on = $f['az'] = true;
            }
            if ($s($r, '入金確定済フラグ') === '9') {
                $on = $f['ny'] = true;
            }
            // [20250805] サポートサービス料があり、入金≧精算で、入金のサポートサービス預り金が 0 か SS料と違う
            if ($s($r, '請求種類') === 'S' && (float) ($r['SS料'] ?? 0) != 0 && (float) ($r['入金'] ?? 0) >= (float) ($r['精算'] ?? 0)) {
                $no = $s($r, '予約番号');
                $ss = (float) $r['SS料'];
                // 現行のまま：行の色は「*」付きの予約番号のまま探す（見つからず 0 になる）。メッセージは「*」を外して探す
                $z1 = $this->repo->nyukinSazukin($no);
                if ($z1 == 0 || $z1 != $ss) {
                    $on = $f['ss'] = true;
                }
                $z2 = str_contains($no, '*') ? $this->repo->nyukinSazukin(str_replace('*', '', $no)) : $z1;
                if ($z2 == 0 || $z2 != $ss) {
                    $ssMsg[] = ['title' => self::T, 'message' => 'サポートサービス預り金の補正が必要です [ 予約番号：' . $no . ' ]'];
                }
            }
            if ($on) {
                $pink[] = $i;
            }
        }
        $m = [];
        foreach ([['mi', '精算請求されていないデータがあります'], ['sa', '使用料差額が「0」以外のデータがあります'],
            ['az', '預り金残高≠「0」のデータがあります'], ['ny', '入金済で未確定のデータがあります']] as [$k, $msg]) {
            if ($f[$k]) {
                $m[] = ['title' => self::T, 'message' => $msg];
            }
        }
        $m = [...$m, ...$ssMsg];
        if ($rows === []) {
            $m[] = ['title' => self::T, 'message' => '指定された基準日のデータが存在しません'];
        }
        // 現行 SumCalc：公・収 以外の行ごとに（題は「入金確定」のまま）
        foreach ($rows as $r) {
            if (! in_array($s($r, '利益'), ['公', '収'], true)) {
                $m[] = ['title' => '入金確定', 'message' => '公益、収益以外の入金方法の設定がありました。'];
            }
        }

        return ['rows' => $rows, 'pink' => $pink, 'ok' => ! ($f['mi'] || $f['sa'] || $f['az'] || $f['ss']), 'messages' => $m];
    }

    /**
     * @param array<string, mixed> $r
     * @return array<string, mixed>
     */
    private static function norm(array $r): array
    {
        // PostgreSQL は引用符なしの別名を小文字にする（SS料 → ss料）。現行の DataTable は大文字小文字を区別しないので、現行の名前に戻す
        if (array_key_exists('ss料', $r)) {
            $out = [];
            foreach ($r as $k => $v) {
                $out[$k === 'ss料' ? 'SS料' : $k] = $v;
            }
            $r = $out;
        }
        foreach (self::NUM as $k) {
            if (array_key_exists($k, $r) && is_string($r[$k]) && preg_match('/^-?\d+$/', $r[$k]) === 1) {
                $r[$k] = (int) $r[$k];
            }
        }

        return $r;
    }

    /** 予約番号（「*」を外して 年度2桁＋連番5桁）
     * @param array<string, mixed> $r
     * @return array{0:int,1:int}
     */
    private static function yoyakuNo(array $r): array
    {
        $no = str_replace('*', '', (string) ($r['予約番号'] ?? ''));

        return [(int) substr($no, 0, 2), (int) substr($no, 2, 5)];
    }

    private static function slash(int $ymd): string
    {
        $s = sprintf('%08d', $ymd);

        return substr($s, 0, 4) . '/' . substr($s, 4, 2) . '/' . substr($s, 6, 2);
    }

    private function output(Spreadsheet $book, string $format, string $name): Response
    {
        if ($format === 'html') {
            return response()->stream(function () use ($book) {
                $w = new Html($book);
                $w->writeAllSheets();
                $w->setEmbedImages(true);
                $w->save('php://output');
            }, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
        }

        return response()->streamDownload(fn () => (new Xlsx($book))->save('php://output'), $name,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
