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
use Symfony\Component\HttpFoundation\Response;

/**
 * No.45 入金済額未処理一覧（現行 Act.Zuizi.NyukinzumigakuMisyoriIchiran の FormNyukinzumigakuMisyoriIchiran。管理帳票 FormKanri）
 *
 *   GET  /api/kingaku/no045/init    テンプレートの一覧
 *   GET  /api/kingaku/no045/list    表示（Shiborikomi：使用終了日 <= 基準日）。kijun が無いときは現行の起動時（WHERE 0 = 1）
 *   POST /api/kingaku/no045/output  印刷・Excel・PDF・CSV（OutPutShori_NyukinzumigakuMisyoriIchiran。最後に入金済額の合計）
 *
 * 2026-12-04 古屋さん依頼「お金：No.45 入金済額未処理一覧」
 */
class No045NyukinzumigakuMisyoriController extends Controller
{
    public const PROGRAM = 'Act.Zuizi.NyukinzumigakuMisyoriIchiran';

    /** テンプレートごとの並び（現行 設定シートの **Sort） */
    private const SORT = ['入金済額未処理一覧.xlsx' => '予約番号'];

    private const T = '入金済額未処理一覧';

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

    /** 現行 Shiborikomi → ShiborikomiExecute（LoadMainDataTable） */
    public function list(Request $request): JsonResponse
    {
        $v = $request->validate(['tpl' => ['required', 'string'], 'kijun' => ['nullable', 'integer']]);
        $this->kanri->path(self::PROGRAM, $v['tpl']);
        if (empty($v['kijun'])) {
            // 現行の起動時・表示する前（WHERE 0 = 1）
            return response()->json(['rows' => []]);
        }
        $rows = $this->repo->read(self::PROGRAM, pathinfo($v['tpl'], PATHINFO_FILENAME), '使用終了日 <= :k',
            ['k' => KanriService::slash((int) $v['kijun'])], self::SORT[$v['tpl']] ?? '');

        return response()->json(['rows' => $rows]);
    }

    /** 現行 OutPutButtons：テンプレートが「入金済額未処理一覧.xlsx」のときだけ出す（ほかの名前は何もしない） */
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
            // 現行：この画面の CSV はいつも見出しを書く。文字は "" で囲む
            return $this->report->csvResponse($rows, $sheet, true);
        }
        // 現行：基準日は出力したときの画面の基準日（表示したときの日ではない）
        $kijun = KanriService::date($v['kijun'] ?? null);
        $h = fn (string $date, bool $withKijun) => function (CellReport $x, int $p, array $row) use ($date, $withKijun, $kijun): void {
            $x->cell($date, new \DateTimeImmutable());
            $x->cell('**[ページ]', $p);
            // 現行：明細の行ごとに **[基準日] を書くので、明細のあるページだけ基準日が出る
            if ($withKijun && $kijun !== null) {
                $x->cell('**[基準日]', $kijun);
            }
            KanriService::putHeader($x, $row);
        };
        // 2026-12-04 古屋さん依頼「AI 確認の NG の直し」：印刷・PDF はページごとに HTML にする（ページが多いとメモリが足りなくなるため）
        CellReport::streamHtmlFor($v['format'] === 'html');
        $book = KanriService::printList($path, $sheet, $rows, $h('**[作成日]', true), $h('**[発行日]', false),
            function (CellReport $x, int $p): void {
                $x->cell('**[作成日]', new \DateTimeImmutable());
                $x->cell('**[ページ]', $p);
            },
            function (CellReport $x, int $y, array $rows): void {
                $x->text('**使用終了日', '＊＊　合　　計　＊＊', 0, $y);
                $x->cell('**入金済額', array_sum(array_map(fn ($r) => (int) ($r['入金済額'] ?? 0), $rows)), 0, $y);
            });

        return $this->kanri->output($book, $v['format'], $sheet . '.xlsx');
    }
}
