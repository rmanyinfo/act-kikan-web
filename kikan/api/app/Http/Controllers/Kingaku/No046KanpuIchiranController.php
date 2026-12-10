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
 * No.46 還付一覧表（現行 Act.Zuizi.KanpuIchiran の FormKanpuIchiran「還付・預り金返金一覧」。管理帳票 FormKanri）
 *
 *   GET  /api/kingaku/no046/init    テンプレートの一覧・列
 *   GET  /api/kingaku/no046/list    表示（Shiborikomi：還付発生日の期間。預り金返金一覧表は預り金だけ）。s が無いときは現行の起動時（WHERE 0 = 1）
 *   POST /api/kingaku/no046/output  印刷・Excel・PDF・CSV（OutPutShori_KANPU・OutPutShori_AZUKARI。最後に件数と合計）
 *
 * 2026-12-04 古屋さん依頼「お金：No.46 還付一覧表」
 */
class No046KanpuIchiranController extends Controller
{
    public const PROGRAM = 'Act.Zuizi.KanpuIchiran';

    /** テンプレートごとの並び（現行 設定シートの **Sort） */
    private const SORT = ['還付一覧表.xlsx' => '還付発生日,予約番号', '預り金返金一覧表.xlsx' => '還付発生日,予約番号'];

    /** テンプレートごとの合計する列（現行 OutPutShori_KANPU は入金金額、OutPutShori_AZUKARI は返金金額） */
    private const SUM = ['還付一覧表.xlsx' => '入金金額', '預り金返金一覧表.xlsx' => '返金金額'];

    private const T = '還付・預り金返金一覧';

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
        $v = $request->validate(['tpl' => ['required', 'string'], 's' => ['nullable', 'integer'], 'e' => ['nullable', 'integer']]);
        $this->kanri->path(self::PROGRAM, $v['tpl']);
        if (empty($v['s'])) {
            // 現行の起動時・表示する前（WHERE 0 = 1）
            return response()->json(['rows' => []]);
        }
        $where = '還付発生日 >= :s AND 還付発生日 <= :e';
        if ($v['tpl'] === '預り金返金一覧表.xlsx') {
            $where .= " AND 預り金 = '預り金'";
        }
        $rows = $this->repo->read(self::PROGRAM, pathinfo($v['tpl'], PATHINFO_FILENAME), $where,
            ['s' => KanriService::slash((int) $v['s']), 'e' => KanriService::slash((int) ($v['e'] ?? 0))], self::SORT[$v['tpl']] ?? '');

        return response()->json(['rows' => $rows]);
    }

    /** 現行 OutPutButtons → OutPutShori_KANPU（還付一覧表）・OutPutShori_AZUKARI（預り金返金一覧表） */
    public function output(Request $request): Response
    {
        $v = $request->validate([
            'tpl' => ['required', 'string'], 'format' => ['required', 'in:html,xlsx,csv'],
            'rows' => ['present', 'array'], 's' => ['nullable', 'integer'], 'e' => ['nullable', 'integer'],
        ]);
        // 2026/12/07 太田さん回答 No.103「Web版で出力時にひと月分毎の出力に」（古屋さん依頼「進めてください」）：Excel は 1 か月分まで。印刷・PDF は 1 年分まで（No.99 の案で仮に。2026-12-10）
        KanriService::outputLimit($v['format'], $v['s'] ?? null, $v['e'] ?? null);
        $path = $this->kanri->path(self::PROGRAM, $v['tpl']);
        $rows = KanriService::rows($v['rows']);
        if ($rows === []) {
            throw new KikanMessageException(self::T, '該当データがありません');
        }
        $sheet = pathinfo($v['tpl'], PATHINFO_FILENAME);
        if ($v['format'] === 'csv') {
            // 現行：CSV書出ボタン（見出しなしの指定）のときに見出しを書いている（逆になっている）。ボタンは一つなので、いつも見出しあり
            return $this->report->csvResponse($rows, $sheet, true);
        }
        // 現行：見出しの開始日・終了日は、出力したときの画面の日を「yyyy/MM/dd」の文字で書く
        $s = empty($v['s']) ? '' : KanriService::slash((int) $v['s']);
        $e = empty($v['e']) ? '' : KanriService::slash((int) $v['e']);
        $head = function (CellReport $x, int $p) use ($s, $e): void {
            $x->cell('**[発行日]', new \DateTimeImmutable());
            $x->cell('**[ページ]', $p);
            $x->text('**[開始日]', $s);
            $x->text('**[終了日]', $e);
        };
        // 最後の行のあとの改ページの見出し：最後の行の還付発生日
        $after = function (CellReport $x, int $p, array $last) use ($head): void {
            $head($x, $p);
            $d = KanriService::date(str_replace('/', '', (string) ($last['還付発生日'] ?? '')));
            if ($d !== null) {
                $x->cell('**[還付発生日]', $d);
            }
        };
        $col = self::SUM[$v['tpl']] ?? '入金金額';
        // 2026-12-04 古屋さん依頼「AI 確認の NG の直し」：印刷・PDF はページごとに HTML にする（ページが多いとメモリが足りなくなるため）
        CellReport::streamHtmlFor($v['format'] === 'html');
        $book = KanriService::printList($path, $sheet, $rows,
            function (CellReport $x, int $p, array $row) use ($head): void {
                $head($x, $p);
                KanriService::putHeader($x, $row);
            },
            $after, $after,
            function (CellReport $x, int $y, array $rows) use ($col): void {
                $x->text('**顧客コード', '【　合 計　】', 0, $y);
                $x->text('**顧客住所', count($rows) . ' 件', 0, $y);
                $x->cell('**' . $col, array_sum(array_map(fn ($r) => (int) ($r[$col] ?? 0), $rows)), 0, $y);
            });

        return $this->kanri->output($book, $v['format'], $sheet . '.xlsx');
    }
}
