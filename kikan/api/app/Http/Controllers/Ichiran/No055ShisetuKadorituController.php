<?php

declare(strict_types=1);

namespace App\Http\Controllers\Ichiran;

use App\Exceptions\KikanMessageException;
use App\Http\Controllers\Controller;
use App\Repositories\Ichiran\No055ShisetuKadorituRepository;
use App\Services\Common\CellReport;
use App\Services\Common\KanriService;
use App\Services\Common\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Symfony\Component\HttpFoundation\Response;

/**
 * No.55 部屋別稼働率集計情報（現行 Act.Zuizi.ShisetuKadoritu の FormShisetuKadoritu「部屋別施設稼働率」。管理帳票 FormKanri）
 *
 *   GET  /api/ichiran/no055/init    年度のコンボ・テンプレート
 *   GET  /api/ichiran/no055/list    表示（Shiborikomi）
 *   POST /api/ichiran/no055/output  印刷・Excel・PDF（部屋ごとに 12 か月を横に並べる）・CSV（見出しあり）
 *
 * 2026-12-04 古屋さん依頼「集計：No.55 部屋別稼働率集計情報」
 */
class No055ShisetuKadorituController extends Controller
{
    public const PROGRAM = 'Act.Zuizi.ShisetuKadoritu';

    /** 現行 OutPutButtons はテンプレートの選択を見ず、いつも「部屋別施設稼働率.xlsx」 */
    private const TEMPLATE = '部屋別施設稼働率.xlsx';

    /** get_data.sql の列（起動時の一覧の列にも使う）。区分の 2 列は「#,0」（現行 setFormat） */
    private const COLS = [
        ['name' => '施設コード', 'num' => false], ['name' => '施設名称', 'num' => false], ['name' => '部屋コード', 'num' => false],
        ['name' => '部屋名称', 'num' => false], ['name' => '月', 'num' => false],
        ['name' => '利用率（日）', 'num' => false], ['name' => '利用可能数（日）', 'num' => true], ['name' => '利用実数（日）', 'num' => true],
        ['name' => '利用率（区分）', 'num' => false], ['name' => '利用可能数（区分）', 'num' => true], ['name' => '利用実数（区分）', 'num' => true],
    ];

    /** 曜日の選び方（現行 RadioButton3〜8）：帳票のタイトル */
    private const TITLE = [
        'tujo' => 'アクトシティ浜松　部屋別施設稼働率（平日・土日祝）',
        'heijitu' => 'アクトシティ浜松　部屋別施設稼働率（平日）',
        'donichi' => 'アクトシティ浜松　部屋別施設稼働率（土日祝）',
        'do' => 'アクトシティ浜松　部屋別施設稼働率（土）',
        'nichi' => 'アクトシティ浜松　部屋別施設稼働率（日）',
        'syuku' => 'アクトシティ浜松　部屋別施設稼働率（祝）',
    ];

    public function __construct(
        private readonly No055ShisetuKadorituRepository $repo,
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
        [$add1, $add2, $add3] = self::adds($v['youbi']);
        $hon = $v['taisyo'] === 'honyoyaku';
        $replace = [
            '@tmp_tenkenSIBO' => $add3,
            '@tmp_yoyakujyokyo' => $hon ? $add1 : $add2,
            '@tmp_tenjicnt' => $hon ? 'tmp_tenjicnt14' : 'tmp_tenjicnt4',
        ];
        $rows = $this->repo->read((int) $v['year'], $replace);

        return response()->json(['rows' => $rows]);
    }

    /** 現行 OutPutButtons → OutPutShori */
    public function output(Request $request): Response
    {
        $v = $request->validate([
            'format' => ['required', 'in:html,xlsx,csv'], 'rows' => ['present', 'array'],
            // 見出しの年度・タイトルは出力したときの画面の値（現行どおり）
            'year' => ['present', 'nullable', 'string', 'max:4'], 'youbi' => ['required', 'in:tujo,heijitu,donichi,do,nichi,syuku'],
        ]);
        $path = $this->kanri->path(self::PROGRAM, self::TEMPLATE);
        $rows = KanriService::rows($v['rows']);
        if ($rows === []) {
            throw new KikanMessageException('部屋別施設稼働率', '該当データがありません');
        }
        $sheet = pathinfo(self::TEMPLATE, PATHINFO_FILENAME);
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
     * 現行 Shiborikomi の strADDSql1〜3（曜日の選び方で決まる文字）
     *
     * @return array{string, string, string}
     */
    private static function adds(string $youbi): array
    {
        $hon = "(dankai = '4' OR dankai = '5' OR dankai = '9')";

        return match ($youbi) {
            'tujo' => ["(select * from tmp_yoyakujyokyo where  dankai = '4' OR dankai = '5' OR dankai = '9') vx ", 'tmp_yoyakujyokyo ', ' '],
            'heijitu' => [
                "(select * from tmp_yoyakujyokyo where {$hon} AND syukubi <> '#' AND (youbi ='月' OR youbi ='火' OR youbi ='水' OR youbi ='木' OR youbi ='金') ) vx ",
                "(select * from tmp_yoyakujyokyo where  syukubi <> '#' AND (youbi ='月' OR youbi ='火' OR youbi ='水' OR youbi ='木' OR youbi ='金') ) vx ",
                " AND (syukubi <> '#' AND (youbi ='月' OR youbi ='火' OR youbi ='水' OR youbi ='木' OR youbi ='金')) ",
            ],
            'donichi' => [
                "(select * from tmp_yoyakujyokyo where {$hon} AND (youbi ='土' OR youbi ='日' OR syukubi ='#' )) vx ",
                "(select * from tmp_yoyakujyokyo where  youbi ='土' OR youbi ='日' OR syukubi ='#'  ) vx ",
                " AND ( youbi ='土' OR youbi ='日' OR syukubi ='#' ) ",
            ],
            'do' => [
                "(select * from tmp_yoyakujyokyo where {$hon} AND youbi ='土' AND syukubi <> '#' ) vx ",
                "(select * from tmp_yoyakujyokyo where  youbi ='土' AND syukubi <> '#' ) vx ",
                " AND ( youbi ='土' AND syukubi <> '#' ) ",
            ],
            'nichi' => [
                "(select * from tmp_yoyakujyokyo where {$hon} AND youbi ='日' AND syukubi <> '#' ) vx ",
                "(select * from tmp_yoyakujyokyo where  youbi ='日' AND syukubi <> '#' ) vx ",
                " AND ( youbi ='日' AND syukubi <> '#' ) ",
            ],
            default => [
                "(select * from tmp_yoyakujyokyo where {$hon} AND syukubi = '#' ) vx ",
                "(select * from tmp_yoyakujyokyo where syukubi = '#' ) vx ",
                " AND syukubi = '#' ",
            ],
        };
    }

    /**
     * 現行 OutPutShori・KaiPageShori
     *   ・1 回目（日）はシート「部屋別施設稼働率」→ 改ページで「(2)」。2 回目（区分）は「(3)」→ 改ページで「(4)」
     *   ・最大行数は 1・3 ページ目が 17 部屋 × 12 か月、2・4 ページ目が 27 部屋 × 12 か月（設定シートの値は使わない）
     *   ・部屋ごとに 2 行下へずらし、「**利用実数1〜12」「**利用可能数1〜12」「**利用率1〜12」に月の値。施設 21 の部屋 2001 で一番上に戻る
     *   ・「3月」の行で、その部屋の年間（**利用実数・**利用可能数・**利用率 = 実数 ÷ 可能数 の小数 1 けた）
     *
     * @param list<array<string, mixed>> $rows
     */
    private function print(string $path, string $sheet, array $rows, string $year, string $title): Spreadsheet
    {
        $x = new CellReport($path);
        $p = 1;
        $y = 0;
        $heyakey = '';
        $heyaCnt = -2;
        $tukiCnt = 0;
        $jisuuS = 0;
        $kanousuS = 0;
        $x->pageStart($sheet);
        for ($i = 0; $i <= 1; $i++) {
            foreach ($rows as $row) {
                $max = ($p === 2 || $p === 4) ? 27 * 12 : 17 * 12;
                $heya = (string) ($row['部屋コード'] ?? '');
                if ($heyakey !== $heya) {
                    $heyakey = $heya;
                    $tukiCnt = 1;
                    $heyaCnt += 2;
                    $jisuuS = 0;
                    $kanousuS = 0;
                    if ($heya === '2001' && (string) ($row['施設コード'] ?? '') === '21') {
                        $heyaCnt = 0;
                    }
                }
                // KaiPageShori
                if ($y > 0 && $y > $max - 1) {
                    $x->pageStart($sheet . ($i === 0 ? '(2)' : '(4)'));
                    $p++;
                    $y = 0;
                }
                if ($y === 0) {
                    $x->cell('**[発行日]', new \DateTimeImmutable());
                    $x->cell('**[ページ]', $p);
                    $x->text('**[年度]', $year . '年度');
                    $x->text('**[タイトル]', $title);
                    KanriService::putHeader($x, $row);
                }

                $k = $i === 0 ? '（日）' : '（区分）';
                $jisuu = (int) ($row['利用実数' . $k] ?? 0);
                $kanousu = (int) ($row['利用可能数' . $k] ?? 0);
                $ritu = $row['利用率' . $k] ?? null;
                $ritu = $ritu === null ? '0.0%' : (string) $ritu;
                $jisuuS += $jisuu;
                $kanousuS += $kanousu;

                $x->cell('**利用実数' . $tukiCnt, $jisuu, 0, $heyaCnt);
                $x->cell('**利用可能数' . $tukiCnt, $kanousu, 0, $heyaCnt);
                $x->text('**利用率' . $tukiCnt, $ritu, 0, $heyaCnt);
                if ((string) ($row['月'] ?? '') === '3月') {
                    $x->cell('**利用実数', $jisuuS, 0, $heyaCnt);
                    $x->cell('**利用可能数', $kanousuS, 0, $heyaCnt);
                    $x->text('**利用率', self::rate($jisuuS, $kanousuS), 0, $heyaCnt);
                }
                $y++;
                $tukiCnt++;
            }
            if ($i === 0) {
                $p++;
                $tukiCnt = 1;
                $x->pageStart($sheet . '(3)');
                $y = 0;
                $x->text('**[年度]', $year . '年度');
                $heyaCnt = -2;
            }
        }
        $x->pageEnd();

        return $x->finish();
    }

    /**
     * 現行 Math.Round((実数 / 可能数) * 100, 1, AwayFromZero).ToString("0.0") & "%"
     * 可能数が 0 のときは「0.0%」と出す（2026-12-09 ふるやさん決定・太田さん確認事項 No.73 のおすすめ B）。
     * 現行との違い：現行は 0 で割るので「NaN%」（実数も 0）・「∞%」（実数が 1 以上）と出ていた
     */
    private static function rate(int $jisuu, int $kanousu): string
    {
        if ($kanousu === 0) {
            return '0.0%';
        }

        return number_format(round($jisuu / $kanousu * 100, 1, PHP_ROUND_HALF_UP), 1, '.', '') . '%';
    }
}
