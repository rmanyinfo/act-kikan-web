<?php

declare(strict_types=1);

namespace App\Http\Controllers\Ichiran;

use App\Exceptions\KikanMessageException;
use App\Http\Controllers\Controller;
use App\Repositories\Ichiran\No054KadorituRepository;
use App\Services\Common\CellReport;
use App\Services\Common\KanriService;
use App\Services\Common\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Symfony\Component\HttpFoundation\Response;

/**
 * No.54 施設別稼働率集計情報（現行 Act.Zuizi.KadorituSyukeiJoho の FormKadorituSyukeiJoho「稼働率集計情報」。管理帳票 FormKanri）
 *
 *   GET  /api/ichiran/no054/init    年度のコンボ・テンプレート
 *   GET  /api/ichiran/no054/list    表示（Shiborikomi）
 *   POST /api/ichiran/no054/output  印刷・Excel・PDF（施設ごとに合計）・CSV（見出しあり）
 *
 * 2026-12-04 古屋さん依頼「集計：No.54 施設別稼働率集計情報」
 */
class No054KadorituSyukeiJohoController extends Controller
{
    public const PROGRAM = 'Act.Zuizi.KadorituSyukeiJoho';

    /** get_data.sql の列（起動時の一覧の列にも使う）。区分の 4 列は「#,0」（現行 setFormat） */
    private const COLS = [
        ['name' => '施設コード', 'num' => false], ['name' => '施設名称', 'num' => false], ['name' => '月', 'num' => false],
        ['name' => '利用率（日）', 'num' => false], ['name' => '利用可能数（日）', 'num' => true], ['name' => '利用実数（日）', 'num' => true],
        ['name' => '財団事業（日）', 'num' => true], ['name' => 'その他（日）', 'num' => true], ['name' => '入場者数（人）', 'num' => true],
        ['name' => '利用率（区分）', 'num' => false], ['name' => '利用可能数（区分）', 'num' => true], ['name' => '利用実数（区分）', 'num' => true],
        ['name' => '財団事業（区分）', 'num' => true], ['name' => 'その他（区分）', 'num' => true],
    ];

    /** 曜日の選び方（現行 RadioButton3〜8）：帳票のタイトル */
    private const TITLE = [
        'tujo' => '稼　働　率　集　計　情　報　（平日・土日祝）',
        'heijitu' => '稼　働　率　集　計　情　報　（平日）',
        'donichi' => '稼　働　率　集　計　情　報　（土日祝）',
        'do' => '稼　働　率　集　計　情　報　（土）',
        'nichi' => '稼　働　率　集　計　情　報　（日）',
        'syuku' => '稼　働　率　集　計　情　報　（祝）',
    ];

    public function __construct(
        private readonly No054KadorituRepository $repo,
        private readonly KanriService $kanri,
        private readonly ReportService $report,
    ) {
    }

    public function init(): JsonResponse
    {
        $years = array_map(fn ($r) => (string) $r['年度'], $this->repo->years());

        return response()->json(['templates' => $this->kanri->templates(self::PROGRAM), 'cols' => self::COLS, 'years' => $years]);
    }

    /**
     * 現行 Shiborikomi
     *   ・年度：4 月〜翌年 3 月
     *   ・対象：本予約、イベント済み（段階 4・5・9）／全て
     *   ・曜日：通常（平日、土日祝）／平日／土日祝／土／日／祝（祝は m_calendar の「#」）
     */
    public function list(Request $request): JsonResponse
    {
        $v = $request->validate([
            'year' => ['required', 'integer', 'min:1900', 'max:2999'],
            'taisyo' => ['required', 'in:honyoyaku,all'],
            'youbi' => ['required', 'in:tujo,heijitu,donichi,do,nichi,syuku'],
        ]);
        [$add1, $add2, $add3, $add4] = self::adds($v['youbi']);
        $hon = $v['taisyo'] === 'honyoyaku';
        $replace = [
            '@tmp_tenkenSIBO' => $add3,
            '@SYOSAISQL1' => $add4,
            '@tmp_yoyakujyokyo' => $hon ? $add1 : $add2,
            '@cdankai' => $hon ? " (C.DANKAI='4' OR C.DANKAI='5') AND " : ' ',
            '@tmp_tenjicnt' => $hon ? 'tmp_tenjicnt14' : 'tmp_tenjicnt4',
        ];
        $rows = $this->repo->read((int) $v['year'], $replace);

        return response()->json(['rows' => $rows]);
    }

    /** 現行 OutPutButtons → OutPutShori */
    public function output(Request $request): Response
    {
        $v = $request->validate([
            'tpl' => ['required', 'string'], 'format' => ['required', 'in:html,xlsx,csv'], 'rows' => ['present', 'array'],
            // 見出しの年度・タイトルは出力したときの画面の値（現行どおり）
            'year' => ['present', 'nullable', 'string', 'max:4'], 'youbi' => ['required', 'in:tujo,heijitu,donichi,do,nichi,syuku'],
        ]);
        $path = $this->kanri->path(self::PROGRAM, $v['tpl']);
        $rows = KanriService::rows($v['rows']);
        if ($rows === []) {
            throw new KikanMessageException('稼働率集計情報', '該当データがありません');
        }
        $sheet = pathinfo($v['tpl'], PATHINFO_FILENAME);
        if ($v['format'] === 'csv') {
            return $this->report->csvResponse($rows, $sheet, true);
        }

        try {
            // 2026-12-04 古屋さん依頼「AI 確認の NG の直し」：印刷・PDF はページごとに HTML にする（ページが多いとメモリが足りなくなるため）
            CellReport::streamHtmlFor($v['format'] === 'html');
            $book = $this->print($path, $sheet, $rows, (string) ($v['year'] ?? ''), self::TITLE[$v['youbi']]);
        } catch (\RuntimeException $e) {
            throw new KikanMessageException('エラー', $e->getMessage());
        }

        return $this->kanri->output($book, $v['format'], $sheet . '.xlsx');
    }

    /**
     * 現行 Shiborikomi の strADDSql1〜4（曜日の選び方で決まる文字）
     *
     * @return array{string, string, string, string}
     */
    private static function adds(string $youbi): array
    {
        $hon = "(dankai = '4' OR dankai = '5' OR dankai = '9')";

        return match ($youbi) {
            'tujo' => ["(select * from tmp_yoyakujyokyo where  dankai = '4' OR dankai = '5' OR dankai = '9') vx ", 'tmp_yoyakujyokyo ', ' ', 'as x ) '],
            'heijitu' => [
                "(select * from tmp_yoyakujyokyo where {$hon} AND syukubi <> '#' AND (youbi ='月' OR youbi ='火' OR youbi ='水' OR youbi ='木' OR youbi ='金') ) vx ",
                "(select * from tmp_yoyakujyokyo where  syukubi <> '#' AND (youbi ='月' OR youbi ='火' OR youbi ='水' OR youbi ='木' OR youbi ='金') ) vx ",
                " AND (syukubi <> '#' AND (youbi ='月' OR youbi ='火' OR youbi ='水' OR youbi ='木' OR youbi ='金')) ",
                "as x WHERE x.syukubi <> '#' AND (x.youbcd = 2 OR x.youbcd = 3 OR x.youbcd = 4 OR x.youbcd = 5 OR x.youbcd = 6) ) ",
            ],
            'donichi' => [
                "(select * from tmp_yoyakujyokyo where {$hon} AND (youbi ='土' OR youbi ='日' OR syukubi ='#' )) vx ",
                "(select * from tmp_yoyakujyokyo where  youbi ='土' OR youbi ='日' OR syukubi ='#'  ) vx ",
                " AND ( youbi ='土' OR youbi ='日' OR syukubi ='#' ) ",
                "as x WHERE x.youbcd = 1 OR x.youbcd = 7 OR x.syukubi = '#' ) ",
            ],
            'do' => [
                "(select * from tmp_yoyakujyokyo where {$hon} AND youbi ='土' AND syukubi <> '#' ) vx ",
                "(select * from tmp_yoyakujyokyo where  youbi ='土' AND syukubi <> '#' ) vx ",
                " AND ( youbi ='土' AND syukubi <> '#' ) ",
                "as x WHERE x.youbcd = 7 AND x.syukubi <> '#' ) ",
            ],
            'nichi' => [
                "(select * from tmp_yoyakujyokyo where {$hon} AND youbi ='日' AND syukubi <> '#' ) vx ",
                "(select * from tmp_yoyakujyokyo where  youbi ='日' AND syukubi <> '#' ) vx ",
                " AND ( youbi ='日' AND syukubi <> '#' ) ",
                "as x WHERE x.youbcd = 1 AND x.syukubi <> '#' ) ",
            ],
            default => [
                "(select * from tmp_yoyakujyokyo where {$hon} AND syukubi = '#' ) vx ",
                "(select * from tmp_yoyakujyokyo where  syukubi = '#' ) vx ",
                " AND syukubi = '#' ",
                "as x WHERE x.syukubi = '#' ) ",
            ],
        };
    }

    /**
     * 現行 OutPutShori・KaiPageShori
     *   ・y = 0 のとき見出し（発行日・ページ・年度「2026年度」・施設名称1・2・タイトル・**[列名]）。y = 20 の行では施設名称3・4
     *   ・行ごとに「**列名」。施設名称が変わるところ（と最後）で、1 行あけて合計（利用率は 実数 ÷ 可能数）、そのあと 6 行あける
     *
     * @param list<array<string, mixed>> $rows
     */
    private function print(string $path, string $sheet, array $rows, string $year, string $title): Spreadsheet
    {
        $x = new CellReport($path);
        $max = $x->var('**最大行数', 0);
        $dansu = $x->var('**段数', 1);
        $now = new \DateTimeImmutable();
        $x->pageStart($sheet);
        $p = 1;
        $y = 0;
        $keys = ['利用可能数（日）', '利用実数（日）', '財団事業（日）', 'その他（日）', '入場者数（人）', '利用可能数（区分）', '利用実数（区分）', '財団事業（区分）', 'その他（区分）'];
        $sum = array_fill_keys($keys, 0);
        $n = count($rows);
        foreach ($rows as $i => $row) {
            if ($y > 0 && $y > $max - 1) {
                $x->pageEnd();
                $x->pageStart($sheet);
                $p++;
                $y = 0;
            }
            if ($y === 0) {
                $x->cell('**[発行日]', $now);
                $x->cell('**[ページ]', $p);
                $x->text('**[年度]', $year . '年度');
                $x->text('**[施設名称1]', (string) ($row['施設名称'] ?? ''));
                $x->text('**[施設名称2]', (string) ($row['施設名称'] ?? ''));
                $x->text('**[タイトル]', $title);
                KanriService::putHeader($x, $row);
            }
            if ($y === 20) {
                $x->text('**[施設名称3]', (string) ($row['施設名称'] ?? ''));
                $x->text('**[施設名称4]', (string) ($row['施設名称'] ?? ''));
            }
            KanriService::putRow($x, $row, $y);
            foreach ($keys as $k) {
                $sum[$k] += (int) ($row[$k] ?? 0);
            }
            $y += $dansu;
            if ($i === $n - 1 || ($row['施設名称'] ?? null) !== ($rows[$i + 1]['施設名称'] ?? null)) {
                $y++;
                // 現行は Long ÷ Long（可能数が 0 のときは NaN）。Web版は 0 のとき書かない
                if ($sum['利用可能数（日）'] !== 0) {
                    $x->cell('**利用率（日）', $sum['利用実数（日）'] / $sum['利用可能数（日）'], 0, $y);
                }
                if ($sum['利用可能数（区分）'] !== 0) {
                    $x->cell('**利用率（区分）', $sum['利用実数（区分）'] / $sum['利用可能数（区分）'], 0, $y);
                }
                foreach ($keys as $k) {
                    $x->cell('**' . $k, $sum[$k], 0, $y);
                }
                $sum = array_fill_keys($keys, 0);
                $y += 6;
            }
        }
        $x->pageEnd();

        return $x->finish();
    }
}
