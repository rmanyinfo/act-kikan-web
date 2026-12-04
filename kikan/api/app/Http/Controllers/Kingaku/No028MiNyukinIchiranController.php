<?php

declare(strict_types=1);

namespace App\Http\Controllers\Kingaku;

use App\Services\Common\CellReport;
use App\Exceptions\KikanMessageException;
use App\Http\Controllers\Controller;
use App\Repositories\Common\KanriRepository;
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
        $kijun = KanriService::date($v['kijun'] ?? null);

        try {
            // 2026-12-04 古屋さん依頼「AI 確認の NG の直し」：印刷・PDF はページごとに HTML にする（ページが多いとメモリが足りなくなるため）
            CellReport::streamHtmlFor($v['format'] === 'html');
            $book = $this->print($path, $sheet, $rows, $kijun);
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
        return KanriService::printTotal($path, $sheet, $rows, $kijun, '**請求者名', ['請求金額', '入金済額', '未入金額'], '**[発行日]');
    }
}
