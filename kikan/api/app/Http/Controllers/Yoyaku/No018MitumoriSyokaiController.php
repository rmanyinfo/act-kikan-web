<?php

declare(strict_types=1);

namespace App\Http\Controllers\Yoyaku;

use App\Exceptions\DbException;
use App\Exceptions\KikanMessageException;
use App\Http\Controllers\Controller;
use App\Repositories\Yoyaku\No018MitumoriRepository;
use App\Services\Common\ReportService;
use App\Services\Yoyaku\No018MitumoriPrint;
use DateTimeImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * No.18 見積照会（現行 Act.Yoyaku.MitumoriSyokai の FormMitumoriSyokai）
 *
 *   POST /api/yoyaku/no018/search   検索（現行 ReadShori。見積番号があれば明細も）
 *   POST /api/yoyaku/no018/meisai   一覧の「明細」（現行 dgvIchiran_CellContentClick → ReadMeisai・SetFormValue）
 *   POST /api/yoyaku/no018/ast      「ご利用日＊」（現行 chkAST_CheckedChanged：f_mitumori の dayvis・rewymd を書いて明細を読み直す）
 *   POST /api/yoyaku/no018/touroku  「備考①② メモ更新」（現行 btnBikoTouroku_Click）
 *   POST /api/yoyaku/no018/print    見積書・見積明細書（現行 OutPutShori・OutPutShori_Syosai）
 *
 * No.38 サポートサービス見積照会（現行 Act.SS.Yoyaku.MitumoriSyokai）も同じ API を使う（print の variant=ss で帳票の書き方だけ変わる）。
 *
 * 2026-12-03 古屋さん依頼「見積 No.18 見積照会」
 */
class No018MitumoriSyokaiController extends Controller
{
    private const TITLE = '見積照会';

    public function __construct(private readonly No018MitumoriRepository $repo)
    {
    }

    /** 検索（現行 btnSearch_Click → ReadShori。msg のときだけ 0 件のメッセージ＝現行 Shown からの読込は出さない） */
    public function search(Request $r): JsonResponse
    {
        $c = $this->cond($r);
        $messages = [];
        try {
            $rows = $this->repo->ichiran($c);
        } catch (DbException $e) {
            $messages[] = $e->toMessage();
            $rows = [];
        }
        // 見積番号で検索した場合、明細も同時に表示する（現行のコメント）
        $meisai = null;
        if ($c['mitubn'] !== '') {
            $meisai = $this->meisaiOf($c['yoybn'], $c['mitubn'], $messages);
        }
        if ($rows === [] && (bool) $r->input('msg', false)) {
            $messages[] = ['title' => '検索結果', 'message' => '条件に合うデータが見つかりませんでした'];
        }

        return response()->json([
            'rows' => array_map(fn ($x) => ['見積番号' => (int) $x['見積番号'], '見積金額' => $x['見積金額'] === null ? null : (int) $x['見積金額'],
                '種類' => (string) $x['種類'], '＊' => (string) $x['＊']], $rows),
            'meisai' => $meisai,
            'messages' => $messages,
        ]);
    }

    /** 一覧の「明細」（現行 ReadMeisai("", 見積番号)・SetFormValue） */
    public function meisai(Request $r): JsonResponse
    {
        $messages = [];
        $m = $this->meisaiOf('', $this->num($r->input('mitubn'), 8), $messages);

        return response()->json(['meisai' => $m, 'messages' => $messages]);
    }

    /**
     * 「ご利用日＊」が変わったとき（現行 chkAST_CheckedChanged）
     *   現行は画面のチェックが変わるたびに動く（明細を読んだときに見積の値に合わせてチェックが変わったときも。そのときも更新日が今日になる）
     */
    public function ast(Request $r): JsonResponse
    {
        $mitubn = $this->num($r->input('mitubn'), 8);
        $ast = (bool) $r->input('ast', false) ? 1 : 0;
        $messages = [];
        if ($mitubn !== '') {
            try {
                $this->repo->updateAst($mitubn, $ast, (int) date('Ymd'));
            } catch (DbException $e) {
                $messages[] = $e->toMessage();
                $messages[] = ['title' => self::TITLE, 'message' => '更新ができませんでした。'];
            }
        }
        $m = $this->meisaiOf('', $mitubn, $messages);

        return response()->json(['meisai' => $m, 'messages' => $messages]);
    }

    /** 「備考①② メモ更新」（現行 btnBikoTouroku_Click → TourokuShori → UPDATE f_mitumori） */
    public function touroku(Request $r): JsonResponse
    {
        $mitubn = $this->num($r->input('mitubn'), 8);
        $rows = (array) $r->input('rows', []);
        $biko2 = (string) $r->input('biko2', '');
        $memo = (string) $r->input('memo', '');
        $ast = (bool) $r->input('ast', false) ? 1 : 0;
        $ymd = (int) date('Ymd');
        $stage = '';
        $no = '';
        try {
            // 現行は 1 行ずつ別に書いていた。Web版は全部を 1 つのトランザクションで（途中で失敗したら何も変えない）
            $this->repo->tx(function () use ($rows, $mitubn, $biko2, $memo, $ast, $ymd, &$stage, &$no) {
                $stage = 'biko1';
                foreach ($rows as $x) {
                    $x = (array) $x;
                    $no = (string) ($x['no'] ?? '');
                    if (! ctype_digit($no) || ! ctype_digit((string) ($x['mituno'] ?? ''))) {
                        continue; // 明細の無い見積の空の行（現行はここでエラー）
                    }
                    $this->repo->updateBiko1((int) $x['mituno'], (int) $no, $ymd, (string) ($x['biko'] ?? ''));
                }
                $stage = 'biko2';
                $this->repo->updateBiko2($mitubn, $biko2, $memo, $ymd, $ast);
            });
        } catch (DbException $e) {
            $messages = [$e->toMessage()];
            if ($stage === 'biko1') {
                $messages[] = ['title' => self::TITLE, 'message' => '登録できませんでした。[' . $no . ']'];
                $messages[] = ['title' => self::TITLE, 'message' => '見積書(備考①)の更新ができませんでした。'];
            } else {
                $messages[] = ['title' => self::TITLE, 'message' => '予約共通(備考②、メモ)の更新ができませんでした。'];
            }

            return response()->json(['ok' => false, 'messages' => $messages]);
        }

        return response()->json(['ok' => true, 'messages' => [['title' => self::TITLE, 'message' => '更新が完了しました。']]]);
    }

    /** 見積書・見積明細書（kind：mitumori／meisai。format：xlsx／html） */
    public function print(Request $r, ReportService $report): Response
    {
        $kind = (string) $r->input('kind', 'mitumori') === 'meisai' ? 'meisai' : 'mitumori';
        $format = (string) $r->input('format', 'xlsx') === 'html' ? 'html' : 'xlsx';
        $yoybn = $this->num($r->input('yoybn'), 7);
        $mitubn = $this->num($r->input('mitubn'), 8);
        $rows = $mitubn === '' ? [] : $this->repo->meisai($yoybn, $mitubn);
        if ($rows === []) {
            throw new KikanMessageException('', '該当データがありません');
        }
        $biko1 = [];
        foreach ((array) $r->input('biko1', []) as $k => $v) {
            $biko1[(string) $k] = (string) $v;
        }
        $dt = No018MitumoriPrint::table($rows, $biko1);
        $biko2 = (string) $r->input('biko2', '');
        $ast = (bool) $r->input('ast', false);
        $p = new No018MitumoriPrint();
        // No.38 サポートサービス見積照会（現行 Act.SS.Yoyaku.MitumoriSyokai）の帳票の書き方（2026-12-04 古屋さん依頼「サポート：No.38 サポートサービス見積照会」）
        $p->ss = (string) $r->input('variant', '') === 'ss';
        $now = new DateTimeImmutable();
        $book = $kind === 'meisai' ? $p->meisai($dt, $biko2, $ast, $now) : $p->mitumori($dt, $biko2, $ast, $now);
        $name = $kind === 'meisai' ? No018MitumoriPrint::SHEET_MEISAI : No018MitumoriPrint::SHEET_MITU;

        return $format === 'html' ? $report->htmlResponse($book, true) : $report->xlsxResponse($book, $name);
    }

    /**
     * 明細と見積情報（現行 ReadMeisai → SetFormValue）。明細が無ければ null（現行：金額を 0 にして印刷のボタンを止める）
     *
     * @param list<array{title: string, message: string}> $messages
     * @return array<string, mixed>|null
     */
    private function meisaiOf(string $yoybn, string $mitubn, array &$messages): ?array
    {
        if ($mitubn === '') {
            return null;
        }
        try {
            $rows = No018MitumoriPrint::table($this->repo->meisai($yoybn, $mitubn));
        } catch (DbException $e) {
            $messages[] = $e->toMessage();

            return null;
        }
        if ($rows === []) {
            return null;
        }
        $f = $rows[0];
        $n = fn (string $k) => is_numeric((string) ($f[$k] ?? '')) ? (int) $f[$k] : 0;
        $fmt = fn (string $k) => number_format($n($k));
        $yoyno = (string) ($f['予約番号'] ?? '');
        // 予約共通から見積明細データにない情報を取得する（現行のコメント）。予約共通が無ければ予約段階・「ご利用日＊」の押せる／押せないは前のまま（null）
        $dankai = null;
        $astEnabled = null;
        $k = $this->repo->kyotu($yoyno);
        if ($k !== null) {
            $d = (string) ($k['dankai'] ?? '');
            $i = fn (string $c) => (int) ($k[$c] ?? 0);
            $dankai = $this->repo->dankaiName($d);
            if ($d === '1' && $i('kypymd') !== 0) {
                $dankai = '仮予約';
            }
            if ($d === '2' && $i('jigyob') !== 0 && $i('jkcflg') === 1 && $i('jksflg') !== 1) {
                $dankai = '計画書決裁中';
            }
            if ($d === '2' && $i('jigyob') !== 0 && $i('jkcflg') === 1 && $i('jksflg') === 1) {
                $dankai = '計画書決裁済';
            }
            if ($d === '3' && $i('sinseb') !== 0 && $i('ymcflg') === 1 && $i('ymsflg') !== 1) {
                $dankai = '申込書決裁中';
            }
            // 予約段階が見積のみの場合しか日付＊が押せないようにする（現行のコメント）
            $astEnabled = $d === 'M';
        }

        return [
            'rows' => $rows,
            'moyonm' => (string) ($f['催物名'] ?? ''),
            'koknm' => (string) ($f['顧客名漢字'] ?? ''),
            'kokcd' => (string) ($f['顧客コード'] ?? ''),
            'sta' => (string) ($f['開始日'] ?? ''),
            'end' => (string) ($f['終了日'] ?? ''),
            'status' => (string) ($f['所属'] ?? ''),
            'yoybn' => $yoyno,
            'prtymd' => (string) ($f['印刷日'] ?? ''),
            'updymd' => (string) ($f['更新日'] ?? ''),
            'biko2' => (string) ($f['備考2'] ?? ''),
            'memo' => (string) ($f['メモ'] ?? ''),
            'ast' => $n('日付') === 1,
            'dankai' => $dankai,
            'astEnabled' => $astEnabled,
            'kin' => [
                'sise' => $fmt('施設見積額'), 'heya' => $fmt('諸室見積額'), 'air' => $fmt('冷暖房見積額'), 'park' => $fmt('駐車場見積額'),
                'bihin' => $fmt('備品見積額'), 'zatu' => $fmt('雑収入'), 'ss' => $fmt('サポート金額'), 'sono' => $fmt('使用料'),
                'genmen' => $fmt('減免率'), 'total' => $fmt('合計見積額'),
            ],
        ];
    }

    /** @return array{yoybn: string, mitubn: string, kokcd: string, sta?: int, end?: int, ss: bool, mitu: bool, memo: string} */
    private function cond(Request $r): array
    {
        $c = [
            'yoybn' => $this->num($r->input('yoybn'), 7),
            'mitubn' => $this->num($r->input('mitubn'), 8),
            'kokcd' => $this->num($r->input('kokcd'), 7),
            'ss' => (bool) $r->input('ss', false),
            'mitu' => (bool) $r->input('mitu', false),
            'memo' => (string) $r->input('memo', ''),
        ];
        $s = $r->input('siyoub');
        if (is_array($s) && count($s) === 2) {
            $c['sta'] = (int) str_replace(['-', '/'], '', (string) $s[0]);
            $c['end'] = (int) str_replace(['-', '/'], '', (string) $s[1]);
        }

        return $c;
    }

    /** 現行の CustomTextBox（NumericOnly・MaxByteLength）：数字だけ・桁まで */
    private function num(mixed $v, int $len): string
    {
        $v = preg_replace('/\D/', '', (string) $v) ?? '';

        return substr($v, 0, $len);
    }
}
