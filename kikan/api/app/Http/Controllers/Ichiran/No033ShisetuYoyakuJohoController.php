<?php

declare(strict_types=1);

namespace App\Http\Controllers\Ichiran;

use App\Exceptions\KikanMessageException;
use App\Http\Controllers\Controller;
use App\Repositories\Common\KanriRepository;
use App\Services\Common\KanriService;
use App\Services\Common\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * No.33 施設予約情報（現行 Act.Zuizi.ShisetuYoyakuJoho の FormShisetuYoyakuJoho「施設予約情報CSV出力」。管理帳票 FormKanri）
 *
 *   GET  /api/ichiran/no033/init    テンプレートの一覧・列
 *   GET  /api/ichiran/no033/list    表示（Shiborikomi：対象日付が出力期間の中）。s・e が無いときは現行の起動時（WHERE 0 = 1）
 *   POST /api/ichiran/no033/output  CSV書出（印刷・Excel・PDF のボタンは現行で見えない）。見出しあり
 *
 * 2026-12-04 古屋さん依頼「一覧：No.33 施設予約情報」
 */
class No033ShisetuYoyakuJohoController extends Controller
{
    public const PROGRAM = 'Act.Zuizi.ShisetuYoyakuJoho';

    /** テンプレートごとの並び（現行 設定シートの **Sort） */
    private const SORT = [
        '施設予約情報CSV出力.xlsx' => '対象日付,施設コード, 部屋コード',
    ];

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

    /** 現行 Shiborikomi → ShiborikomiExecute */
    public function list(Request $request): JsonResponse
    {
        $v = $request->validate(['tpl' => ['required', 'string'], 's' => ['nullable', 'integer'], 'e' => ['nullable', 'integer']]);
        $this->kanri->path(self::PROGRAM, $v['tpl']);
        if (empty($v['s']) || empty($v['e'])) {
            // 現行の起動時・表示する前（WHERE 0 = 1）
            return response()->json(['rows' => []]);
        }
        $rows = $this->repo->read(self::PROGRAM, pathinfo($v['tpl'], PATHINFO_FILENAME), '対象日付 >= :s AND 対象日付 <= :e',
            ['s' => (int) $v['s'], 'e' => (int) $v['e']], self::SORT[$v['tpl']] ?? '');

        return response()->json(['rows' => $rows]);
    }

    /** 現行 OutPutShori：CSV だけ（見出しはいつも書く。文字は "" で囲む） */
    public function output(Request $request): Response
    {
        $v = $request->validate(['tpl' => ['required', 'string'], 'rows' => ['present', 'array'], 'name' => ['required', 'regex:/^\d{8}-\d{8}$/']]);
        $this->kanri->path(self::PROGRAM, $v['tpl']);
        $rows = KanriService::rows($v['rows']);
        if ($rows === []) {
            throw new KikanMessageException('施設予約情報CSV出力', '該当データがありません');
        }

        // 現行：ファイル名の初めは「開始日-終了日.csv」
        return $this->report->csvResponse($rows, $v['name'], true);
    }
}
