<?php

declare(strict_types=1);

namespace App\Http\Controllers\Ichiran;

use App\Exceptions\KikanMessageException;
use App\Http\Controllers\Controller;
use App\Repositories\Common\KanriRepository;
use App\Repositories\Ichiran\No061MoyoshiYoteiRepository;
use App\Services\Common\CellReport;
use App\Services\Common\KanriService;
use App\Services\Common\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Symfony\Component\HttpFoundation\Response;

/**
 * No.61 催物予定表（技術用）（現行 Act.Zuizi.MoyoshiYotei の FormMoyoshiYotei「ホール催物予定表」。管理帳票 FormKanri）
 *
 *   GET  /api/ichiran/no061/init    テンプレートの一覧・テンプレートごとの列・対象年月のコンボ
 *   GET  /api/ichiran/no061/list    表示（Shiborikomi：テンプレートで get_dai・get_cyu・get_ten・get_oku）
 *   POST /api/ichiran/no061/output  印刷・Excel・PDF（OutPutShori_DAI・CYU・TEN・OKU）・CSV（見出しあり）
 *
 * 2026-12-04 古屋さん依頼「集計：No.61 催物予定表（技術用）」
 */
class No061MoyoshiYoteiController extends Controller
{
    public const PROGRAM = 'Act.Zuizi.MoyoshiYotei';

    /** テンプレートとリソース（現行 Shiborikomi の If 文） */
    private const SQL = [
        '大ホール(A4).xlsx' => 'get_dai',
        '中ホール(A4).xlsx' => 'get_cyu',
        '展示(A4).xlsx' => 'get_ten',
        '屋外(A4).xlsx' => 'get_oku',
    ];

    /** 大ホール・中ホール：列 → 帳票の「**名前」（その日の行を「 / 」でつなぐ） */
    private const JOIN = [
        '大ホール(A4).xlsx' => [
            '主催者名' => '主催者', '催事名' => '催物名', '使用時間帯' => '利用区分', '予約番号' => '予約番号',
            '規模' => '催事規模', 'リハ' => '時間区分', 'リハ主催者名' => 'リハ主催者',
        ],
        '中ホール(A4).xlsx' => [
            '主催者名' => '主催者', '催事名' => '催物名', '使用時間帯' => '利用区分', '予約番号' => '予約番号',
            '規模' => '催事規模', 'リハ1' => '時間区分1', 'リハ2' => '時間区分2', 'リハ主催者名1' => 'リハ主催者1', 'リハ主催者名2' => 'リハ主催者2',
        ],
    ];

    /** 展示・屋外：区分の列・区分の値・列 → 帳票の「**名前」の頭（後ろに区分の番号。その日の最後の行の値） */
    private const SLOT = [
        '展示(A4).xlsx' => ['col' => '展示', 'codes' => ['1', '2', '3'], 'map' => ['主催者名' => '主催者', '催事名' => '催物名', '使用時間帯' => '利用区分', '予約番号' => '予約番号']],
        '屋外(A4).xlsx' => ['col' => '屋外', 'codes' => ['1', '2', '3', '4'], 'map' => ['主催者名' => '主催者', '催事名' => '催物名']],
    ];

    public function __construct(
        private readonly No061MoyoshiYoteiRepository $repo,
        private readonly KanriRepository $kanriRepo,
        private readonly KanriService $kanri,
        private readonly ReportService $report,
    ) {
    }

    public function init(): JsonResponse
    {
        $t = $this->kanri->templates(self::PROGRAM);
        $months = array_map(fn ($r) => (string) $r['年月'], $this->repo->months());

        // 起動時・テンプレートを選び直したあとの列は、テンプレートの SQL の列（現行 FormKanri。行は WHERE 0 = 1 で 0 件）
        return response()->json(['templates' => $t, 'cols' => $this->kanriRepo->columnsAll(self::PROGRAM, $t), 'months' => $months]);
    }

    /** 現行 Shiborikomi：テンプレートのリソースの「B.SIYOUB/100 = 対象年月」 */
    public function list(Request $request): JsonResponse
    {
        $v = $request->validate(['tpl' => ['required', 'string'], 'ym' => ['required', 'date_format:Ym']]);
        $name = self::SQL[$v['tpl']] ?? null;
        if ($name === null) {
            // 現行は SQL が空になり、エラーになる
            throw new KikanMessageException('エラー', 'テンプレート「' . $v['tpl'] . '」の読み方がありません');
        }

        return response()->json(['rows' => $this->repo->read($name, (int) $v['ym'])]);
    }

    /** 現行 OutPutButtons → OutPutShori_DAI・CYU・TEN・OKU */
    public function output(Request $request): Response
    {
        $v = $request->validate([
            'tpl' => ['required', 'string'], 'format' => ['required', 'in:html,xlsx,csv'], 'rows' => ['present', 'array'],
            // 見出しの年・月は出力したときの対象年月（現行どおり）
            'ym' => ['required', 'date_format:Ym'],
        ]);
        if (! isset(self::SQL[$v['tpl']])) {
            // 現行の OutPutButtons は、どのテンプレートでもなければ何もしない
            throw new KikanMessageException('エラー', 'テンプレート「' . $v['tpl'] . '」の書き方がありません');
        }
        $path = $this->kanri->path(self::PROGRAM, $v['tpl']);
        $rows = KanriService::rows($v['rows']);
        if ($rows === []) {
            throw new KikanMessageException('', '該当データがありません');
        }
        $sheet = pathinfo($v['tpl'], PATHINFO_FILENAME);
        if ($v['format'] === 'csv') {
            return $this->report->csvResponse($rows, $sheet, true);
        }

        try {
            // 2026-12-04 古屋さん依頼「AI 確認の NG の直し」：印刷・PDF はページごとに HTML にする（ページが多いとメモリが足りなくなるため）
            CellReport::streamHtmlFor($v['format'] === 'html');
            $book = $this->print($path, $sheet, $rows, $v['tpl'], $v['ym']);
        } catch (\RuntimeException $e) {
            throw new KikanMessageException('エラー', $e->getMessage());
        }

        return $this->kanri->output($book, $v['format'], $sheet . '.xlsx');
    }

    /**
     * 現行 OutPutShori_DAI・CYU・TEN・OKU・KaiPageShori
     *   ・1 ページ（KaiPageShori はいつも y = 0 で呼ばれるので改ページしない）。行ごとに見出し（**[年]・**[月] など）と **対象年月・**印刷日
     *   ・その日の最後の行で、日の位置（(日 − 1) × 段数）に書く
     *   ・大ホール・中ホール：その日の行の値を「 / 」でつなぐ。3 行目からは「 /  / 」になる（現行のまま）
     *   ・展示・屋外：区分（1〜3、屋外は 1〜4）ごとの欄に、その日のその区分の最後の行の値。**対象年月は区分 1 の行だけで書く
     *
     * @param list<array<string, mixed>> $rows
     */
    private function print(string $path, string $sheet, array $rows, string $tpl, string $ym): Spreadsheet
    {
        $x = new CellReport($path);
        // 2026/12/07 太田さん回答 No.102「令和に修正願います」（古屋さん依頼「進めてください」）：
        // テンプレートの年月の書式は「"平成"e"年"m"月"」（平成が決まった文字）で、2026 年 11 月が「平成8年11月」と出ていた。
        // 現行の Excel も同じ表示だが、Web 版は元号を日付から出す書式（ggge）にする。テンプレートは触らず、出力するときに書式だけ替える
        $x->replaceFormat('"平成"e', '[$-411]ggge');
        $dansu = $x->var('**段数', 1);
        $year = (int) substr($ym, 0, 4);
        $month = (int) substr($ym, 4, 2);
        $now = new \DateTimeImmutable();
        $x->pageStart($sheet);
        // 2026-12-04 古屋さん依頼「AI 確認の NG の直し」：屋外・展示で区分 1 の行が無い月は **対象年月 が空のままで、
        // 日・曜の列（=DATEVALUE(TEXT(対象年月,"yyyy/mm") & "/01") から作る式）が #VALUE! になっていた。
        // 現行の画面では日・曜が出ている（ふるやさん確認）ので、先に対象年月の 1 日を書いておく（区分 1 の行があれば下で同じ月の日付に書き直す）
        $x->cell('**対象年月', new \DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month)));
        $join = self::JOIN[$tpl] ?? null;
        $slot = self::SLOT[$tpl] ?? null;
        // 大ホール・中ホール：つないでいる途中の文字。展示・屋外：区分ごとの値
        $t = [];
        $s = [];
        $n = count($rows);
        foreach ($rows as $i => $row) {
            $this->head($x, $row, $year, $month, $ym);
            $day = self::day($row['使用日'] ?? null);
            if ($join !== null || (string) ($row[$slot['col']] ?? '') === '1') {
                $x->cell('**対象年月', $day);
            }
            $x->cell('**印刷日', $now);
            $last = $i === $n - 1 || ($row['使用日'] ?? null) != ($rows[$i + 1]['使用日'] ?? null);
            if ($join !== null) {
                foreach ($join as $c => $m) {
                    $v = (string) ($row[$c] ?? '');
                    if (! $last && $v !== '') {
                        $t[$c] = ($t[$c] ?? '') === '' ? $v . ' / ' : $t[$c] . ' / ' . $v . ' / ';
                    }
                }
            } else {
                $code = (string) ($row[$slot['col']] ?? '');
                if (in_array($code, $slot['codes'], true)) {
                    foreach ($slot['map'] as $c => $m) {
                        $s[$code][$c] = (string) ($row[$c] ?? '');
                    }
                }
            }
            if (! $last) {
                continue;
            }
            $dy = ((int) substr((string) ($row['使用日'] ?? ''), 6, 2) - 1) * $dansu;
            if ($join !== null) {
                foreach ($join as $c => $m) {
                    $v = (string) ($row[$c] ?? '');
                    $tt = $t[$c] ?? '';
                    // 現行：つないだ文字があって最後の行が空なら、最後の「 / 」を外す
                    $x->text('**' . $m, $tt !== '' && $v === '' ? mb_substr($tt, 0, mb_strlen($tt) - 3) : $tt . $v, 0, $dy);
                }
                $t = [];
            } else {
                foreach ($slot['codes'] as $code) {
                    foreach ($slot['map'] as $c => $m) {
                        $x->text('**' . $m . $code, $s[$code][$c] ?? '', 0, $dy);
                    }
                }
                $s = [];
            }
        }
        $x->pageEnd();

        return $x->finish();
    }

    /** 現行 KaiPageShori（y = 0 で呼ばれる）：日・曜日の欄と見出し */
    private function head(CellReport $x, array $row, int $year, int $month, string $ym): void
    {
        $days = (int) (new \DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month)))->format('t');
        $youbi = ['日', '月', '火', '水', '木', '金', '土'];
        for ($i = 1; $i <= $days; $i++) {
            $x->cell('**日', $i, 0, ($i - 1) * 4);
            $x->text('**曜日', '(' . $youbi[(int) (new \DateTimeImmutable(sprintf('%04d-%02d-%02d', $year, $month, $i)))->format('w')] . ')', 0, ($i - 1) * 4);
        }
        $x->cell('**[発行日]', new \DateTimeImmutable());
        $x->cell('**[ページ]', 1);
        $x->text('**[年]', substr($ym, 0, 4) . '年');
        $x->text('**[月]', substr($ym, 4, 2) . '月');
        KanriService::putHeader($x, $row);
    }

    /** 使用日（20250401）を日付にする（現行 CDate(Format(CInt(使用日), "0000/00/00"))） */
    private static function day(mixed $v): ?\DateTimeImmutable
    {
        $d = \DateTimeImmutable::createFromFormat('!Ymd', sprintf('%08d', (int) $v));

        return $d === false ? null : $d;
    }
}
