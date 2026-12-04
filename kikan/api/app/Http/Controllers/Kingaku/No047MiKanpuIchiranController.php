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
use Symfony\Component\HttpFoundation\Response;

/**
 * No.47 未還付一覧表（現行 Act.Zuizi.MiKanpuIchiran の FormMiKanpuIchiran「未還付・預り金一覧」。管理帳票 FormKanri）
 *
 *   GET  /api/kingaku/no047/init    テンプレートの一覧・列
 *   GET  /api/kingaku/no047/list    表示（Shiborikomi：条件なしで全部。基準日は帳票の見出しだけ）。show=0 は現行の起動時（WHERE 0 = 1）
 *   POST /api/kingaku/no047/output  印刷・Excel・PDF・CSV（OutPutShori_MIKANPU・OutPutShori_AZUKARI。最後に合計）
 *
 * 2026-12-04 古屋さん依頼「お金：No.47 未還付一覧表」
 */
class No047MiKanpuIchiranController extends Controller
{
    public const PROGRAM = 'Act.Zuizi.MiKanpuIchiran';

    /** テンプレートごとの並び（現行 設定シートの **Sort） */
    private const SORT = ['未還付一覧表.xlsx' => '請求番号', '預り金残高一覧表.xlsx' => '預り金番号'];

    /** テンプレートごとの合計（現行：合計の文字を書く列と、合計する列） */
    private const TOTAL = [
        '未還付一覧表.xlsx' => ['**請求者名', ['請求金額', '還付済額', '未還付額']],
        '預り金残高一覧表.xlsx' => ['**顧客名', ['入金額', '返金済額', '残高']],
    ];

    private const T = '未還付・預り金一覧';

    public function __construct(
        private readonly KanriRepository $repo,
        private readonly KanriService $kanri,
        private readonly ReportService $report,
    ) {
    }

    public function init(): JsonResponse
    {
        $t = $this->kanri->templates(self::PROGRAM);

        return response()->json(['templates' => $t, 'cols' => $this->repo->columnsAll(self::PROGRAM, $t)]);
    }

    /** 現行 Shiborikomi：ShiborikomiExecute("")（条件なし） */
    public function list(Request $request): JsonResponse
    {
        $v = $request->validate(['tpl' => ['required', 'string'], 'show' => ['required', 'in:0,1']]);
        $this->kanri->path(self::PROGRAM, $v['tpl']);
        if ((int) $v['show'] === 0) {
            // 現行の起動時・表示する前（WHERE 0 = 1）
            return response()->json(['rows' => []]);
        }
        $rows = $this->repo->read(self::PROGRAM, pathinfo($v['tpl'], PATHINFO_FILENAME), '', [], self::SORT[$v['tpl']] ?? '');

        return response()->json(['rows' => $rows]);
    }

    /** 現行 OutPutButtons → OutPutShori_MIKANPU（未還付一覧表）・OutPutShori_AZUKARI（預り金残高一覧表） */
    public function output(Request $request): Response
    {
        $v = $request->validate([
            'tpl' => ['required', 'string'], 'format' => ['required', 'in:html,xlsx,csv'],
            'rows' => ['present', 'array'], 'kijun' => ['nullable', 'integer'],
        ]);
        $path = $this->kanri->path(self::PROGRAM, $v['tpl']);
        $rows = KanriService::rows($v['rows']);
        if ($rows === []) {
            throw new KikanMessageException(self::T, '該当データがありません');
        }
        $sheet = pathinfo($v['tpl'], PATHINFO_FILENAME);
        if ($v['format'] === 'csv') {
            // 現行：CSV書出ボタンは見出しなし（CSV_NoHeader）
            return $this->report->csvResponse($rows, $sheet, false);
        }
        [$label, $sums] = self::TOTAL[$v['tpl']] ?? self::TOTAL['未還付一覧表.xlsx'];
        // 現行：基準日は表示したときの日（どちらのテンプレートにも **[基準日] は無いので、帳票には出ない）
        // 2026-12-04 古屋さん依頼「AI 確認の NG の直し」：印刷・PDF はページごとに HTML にする（ページが多いとメモリが足りなくなるため）
        CellReport::streamHtmlFor($v['format'] === 'html');
        $book = KanriService::printTotal($path, $sheet, $rows, KanriService::date($v['kijun'] ?? null), $label, $sums, '**[作成日]');

        return $this->kanri->output($book, $v['format'], $sheet . '.xlsx');
    }
}
