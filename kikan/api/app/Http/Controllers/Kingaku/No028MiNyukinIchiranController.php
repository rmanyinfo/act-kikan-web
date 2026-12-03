<?php

declare(strict_types=1);

namespace App\Http\Controllers\Kingaku;

use App\Exceptions\KikanMessageException;
use App\Http\Controllers\Controller;
use App\Repositories\Common\KanriRepository;
use App\Services\Common\CellReport;
use App\Services\Common\KanriService;
use App\Services\Common\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Symfony\Component\HttpFoundation\Response;

/**
 * No.28 未入金一覧表（現行 Act.Zuizi.MiNyukinIchiran の FormMiNyukinIchiran。管理帳票 FormKanri）
 *
 *   GET  /api/kingaku/no028/init    テンプレートの一覧
 *   GET  /api/kingaku/no028/list    表示（Shiborikomi：納期 <= 基準日）。kijun が無いときは現行の起動時（WHERE 0 = 1）
 *   POST /api/kingaku/no028/output  印刷・Excel・PDF・CSV（OutPutShori。最後に合計）
 *
 * 2026-12-04 古屋さん依頼「お金：No.28 未入金一覧表」
 */
class No028MiNyukinIchiranController extends Controller
{
    public const PROGRAM = 'Act.Zuizi.MiNyukinIchiran';

    /** テンプレートごとの並び（現行 設定シートの **Sort） */
    private const SORT = [
        '20200907まで未入金一覧表.xlsx' => '使用終了日,請求番号',
        '未入金一覧表.xlsx' => '使用終了日,請求番号',
    ];

    public function __construct(
        private readonly KanriRepository $repo,
        private readonly KanriService $kanri,
        private readonly ReportService $report,
    ) {
    }

    public function init(): JsonResponse
    {
        return response()->json(['templates' => $this->kanri->templates(self::PROGRAM)]);
    }

    /** 現行 Shiborikomi → ShiborikomiExecute（LoadMainDataTable） */
    public function list(Request $request): JsonResponse
    {
        $v = $request->validate(['tpl' => ['required', 'string'], 'kijun' => ['nullable', 'integer']]);
        $this->kanri->path(self::PROGRAM, $v['tpl']);
        if (empty($v['kijun'])) {
            // 現行の起動時・表示する前（WHERE 0 = 1）
            return response()->json(['rows' => []]);
        }
        $rows = $this->repo->read(self::PROGRAM, pathinfo($v['tpl'], PATHINFO_FILENAME), '納期 <= :k',
            ['k' => KanriService::slash((int) $v['kijun'])], self::SORT[$v['tpl']] ?? '');

        return response()->json(['rows' => $rows]);
    }

    /** 現行 OutPutButtons → OutPutShori */
    public function output(Request $request): Response
    {
        $v = $request->validate([
            'tpl' => ['required', 'string'], 'format' => ['required', 'in:html,xlsx,csv'],
            'rows' => ['present', 'array'], 'kijun' => ['nullable', 'integer'],
        ]);
        $path = $this->kanri->path(self::PROGRAM, $v['tpl']);
        $rows = KanriService::rows($v['rows']);
        if ($rows === []) {
            throw new KikanMessageException('未入金一覧', '該当データがありません');
        }
        $sheet = pathinfo($v['tpl'], PATHINFO_FILENAME);
        if ($v['format'] === 'csv') {
            // 現行：CSV書出ボタンは見出しなし（CSV_NoHeader）。文字は "" で囲む
            return $this->report->csvResponse($rows, $sheet, false);
        }
        $kijun = empty($v['kijun']) ? null : \DateTimeImmutable::createFromFormat('!Y/m/d', KanriService::slash((int) $v['kijun']));

        try {
            $book = $this->print($path, $sheet, $rows, $kijun ?: null);
        } catch (\RuntimeException $e) {
            // 現行：「20200907まで未入金一覧表」はシート名が「未入金一覧表」のため、印刷・Excel・PDF は VBReport のエラーになる（CSV は出る）
            throw new KikanMessageException('エラー', $e->getMessage());
        }

        return $this->kanri->output($book, $v['format'], $sheet . '.xlsx');
    }

    /**
     * 未入金一覧表（現行 OutPutShori）：明細のあと「＊＊　合　　計　＊＊」に 請求金額・入金済額・未入金額の合計
     * 入金方法ごとの小計は現行でコメントになっているので出さない
     *
     * @param list<array<string, mixed>> $rows
     */
    private function print(string $path, string $sheet, array $rows, ?\DateTimeImmutable $kijun): Spreadsheet
    {
        $x = new CellReport($path);
        $max = $x->var('**最大行数', 0);
        $dansu = $x->var('**段数', 1);
        $x->pageStart($sheet);
        $p = 1;
        $y = 0;
        $seikyu = $sumi = $mi = 0;
        $n = count($rows);
        // 現行の改ページ。date が null のときは改ページだけ（見出しは明細の y = 0 で書く）。合計の前は **[発行日]（このテンプレートに無いので書かれない）
        $page = function (array $row, ?string $date) use ($x, &$y, &$p, $max, $sheet, $kijun): void {
            if ($y > 0 && $y > $max - 1) {
                $x->pageEnd();
                $x->pageStart($sheet);
                $p++;
                $y = 0;
                if ($date === null) {
                    return;
                }
                $x->cell($date, new \DateTimeImmutable());
                $x->cell('**[ページ]', $p);
                if ($kijun !== null) {
                    $x->cell('**[基準日]', $kijun);
                }
                if ($row !== []) {
                    KanriService::putHeader($x, $row);
                }
            }
        };
        foreach ($rows as $i => $row) {
            $page([], null);
            if ($y === 0) {
                $x->cell('**[作成日]', new \DateTimeImmutable());
                $x->cell('**[ページ]', $p);
                if ($kijun !== null) {
                    $x->cell('**[基準日]', $kijun);
                }
                KanriService::putHeader($x, $row);
            }
            KanriService::putRow($x, $row, $y);
            $seikyu += (int) ($row['請求金額'] ?? 0);
            $sumi += (int) ($row['入金済額'] ?? 0);
            $mi += (int) ($row['未入金額'] ?? 0);
            if ($i === $n - 1) {
                // 現行：最後の行のあとは一段あけて合計（その前に改ページを確かめる）
                $y += $dansu;
                $page($row, '**[発行日]');
            }
            $y += $dansu;
        }
        $page([], '**[発行日]');
        $x->text('**請求者名', '＊＊　合　　計　＊＊', 0, $y);
        $x->cell('**請求金額', $seikyu, 0, $y);
        $x->cell('**入金済額', $sumi, 0, $y);
        $x->cell('**未入金額', $mi, 0, $y);
        $x->pageEnd();

        return $x->finish();
    }
}
