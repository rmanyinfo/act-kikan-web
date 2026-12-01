<?php

declare(strict_types=1);

namespace App\Http\Controllers\Common;

use App\Http\Controllers\Controller;
use App\Repositories\Common\MasterRepository;
use App\Services\Common\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * 共通部品②の動作確認用サンプル：コード一覧 → 帳票選択 → 出力
 *
 *   POST /api/common/sample/codes/output
 *     { cdsyu, format: 'xlsx'|'html'|'csv', withHeader?: bool, keys: [画面で絞込・並替した後のコードの並び] }
 *
 * 現行の一覧画面（FormKanri）は、画面に出ている内容（絞込・並替の後）をそのまま帳票に出していた。
 * Web版では、画面から「出ている行のキーと並び」だけを受け取り、データはサーバーで読み直して出力する
 * （画面から値そのものを受け取ると、書き換えられた値が帳票に出てしまうため）。
 *
 * コードマスタの pass 列は、読む SQL に入っていないので出力にも出ない。
 * 2026-12-01 古屋さん依頼「共通部品②」
 */
class ReportSampleController extends Controller
{
    /** 列名（＝テンプレートの「**列名」）と、m_code の列の対応 */
    private const COLUMNS = [
        'コード種別' => 'cdsyu',
        'コード'     => 'cd',
        '名称'       => 'nihong',
        '英数名'     => 'eisukn',
        '数値'       => 'suuji',
        '更新日'     => 'rewymd',
        '登録日'     => 'entymd',
    ];

    public function __construct(
        private readonly MasterRepository $repo,
        private readonly ReportService $report,
    ) {
    }

    public function output(Request $request): Response|JsonResponse
    {
        $v = $request->validate([
            'cdsyu'      => ['required', 'string', 'max:6'],
            'format'     => ['required', 'in:xlsx,html,csv'],
            'withHeader' => ['nullable', 'boolean'],
            'keys'       => ['present', 'array'],
            'keys.*'     => ['string', 'max:10'],
        ]);

        // サーバーで読み直し、画面の並び（keys）の順にする。画面に無い行は出さない
        $byCd = [];
        foreach ($this->repo->codes($v['cdsyu']) as $r) {
            $byCd[(string) $r['cd']] = $r;
        }
        $rows = [];
        foreach ($v['keys'] as $cd) {
            if (isset($byCd[$cd])) {
                $rows[] = $this->toCaptions($byCd[$cd]);
            }
        }

        if ($rows === []) {
            // 現行：MsgBox("該当データがありません")
            return response()->json(['messages' => [['title' => '', 'message' => '該当データがありません']], 'focus' => null], 422);
        }

        $template = resource_path('templates/Common/コード一覧.xlsx');
        $name = 'コード一覧';

        if ($v['format'] === 'csv') {
            return $this->report->csvResponse($rows, $name, (bool) ($v['withHeader'] ?? false));
        }

        try {
            $book = $this->report->fill($template, $rows);
        } catch (RuntimeException $e) {
            return response()->json(['messages' => [['title' => '', 'message' => $e->getMessage()]], 'focus' => null], 500);
        }

        return $v['format'] === 'xlsx'
            ? $this->report->xlsxResponse($book, $name)
            : $this->report->htmlResponse($book);
    }

    /**
     * @param array<string, mixed> $r
     * @return array<string, mixed>
     */
    private function toCaptions(array $r): array
    {
        $out = [];
        foreach (self::COLUMNS as $caption => $col) {
            $out[$caption] = $r[$col] ?? null;
        }

        return $out;
    }
}
