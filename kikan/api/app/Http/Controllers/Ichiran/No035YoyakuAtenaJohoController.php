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
 * No.35 予約宛名情報（現行 Act.Zuizi.YoyakuAtenaJoho の FormYoyakuAtenaJoho。管理帳票 FormKanri）
 *
 *   GET  /api/ichiran/no035/init    テンプレートの一覧・列（使用開始日・使用終了日・段階は一覧に出さない）・予約段階のコンボ
 *   GET  /api/ichiran/no035/list    表示（Shiborikomi：使用開始日か使用終了日が使用期間の中・段階・見積のみは出さない）
 *                                   s・e が無いときは現行の起動時（WHERE 0 = 1）
 *   POST /api/ichiran/no035/output  CSV書出（印刷・Excel・PDF のボタンは現行でパネルの外にあり見えない）。見出しあり・出さない列は書かない
 *
 * 2026-12-04 古屋さん依頼「一覧：No.35 予約宛名情報」
 */
class No035YoyakuAtenaJohoController extends Controller
{
    public const PROGRAM = 'Act.Zuizi.YoyakuAtenaJoho';

    /** 現行で一覧に出さない列（Visible = False）。CSV にも書かない */
    public const HIDDEN = ['使用開始日', '使用終了日', '段階'];

    public function __construct(
        private readonly KanriRepository $repo,
        private readonly KanriService $kanri,
        private readonly ReportService $report,
    ) {
    }

    public function init(): JsonResponse
    {
        $t = $this->kanri->templates(self::PROGRAM);
        $cols = array_map(fn ($c) => array_values(array_filter($c, fn ($x) => ! in_array($x['name'], self::HIDDEN, true))),
            $this->repo->columnsAll(self::PROGRAM, $t));

        // 現行 SettingComboBox：先頭に「全段階」（コードは空）
        $dankai = array_map(fn ($r) => ['cd' => (string) $r['コード'], 'name' => (string) $r['段階名称']], $this->repo->rawSelect('Ichiran/No035/get_dankai'));

        return response()->json(['templates' => $t, 'cols' => $cols, 'dankai' => $dankai]);
    }

    /** 現行 Shiborikomi → ShiborikomiExecute */
    public function list(Request $request): JsonResponse
    {
        $v = $request->validate([
            'tpl' => ['required', 'string'], 's' => ['nullable', 'integer'], 'e' => ['nullable', 'integer'],
            'dankai' => ['nullable', 'string', 'max:2'],
        ]);
        $this->kanri->path(self::PROGRAM, $v['tpl']);
        if (empty($v['s']) || empty($v['e'])) {
            // 現行の起動時・表示する前（WHERE 0 = 1）
            return response()->json(['rows' => []]);
        }
        // 現行は日付・段階を文字で埋めていた。Web版はバインド（結果は同じ）
        $where = '((:s1 <= 使用開始日 AND 使用開始日 <= :e1) OR (:s2 <= 使用終了日 AND 使用終了日 <= :e2)) ';
        $params = ['s1' => (int) $v['s'], 'e1' => (int) $v['e'], 's2' => (int) $v['s'], 'e2' => (int) $v['e']];
        if (($v['dankai'] ?? '') !== '') {
            $where .= ' AND (段階 = :d) ';
            $params['d'] = $v['dankai'];
        }
        // 見積のみを出さない
        $where .= " AND (段階 <> 'M') ";
        $rows = $this->repo->read(self::PROGRAM, pathinfo($v['tpl'], PATHINFO_FILENAME), $where, $params, '');

        return response()->json(['rows' => $rows]);
    }

    /** 現行 OutPutShori：CSV だけ（見出しはいつも書く。一覧に出さない列は書かない） */
    public function output(Request $request): Response
    {
        $v = $request->validate(['tpl' => ['required', 'string'], 'rows' => ['present', 'array']]);
        $this->kanri->path(self::PROGRAM, $v['tpl']);
        $rows = KanriService::rows($v['rows']);
        if ($rows === []) {
            throw new KikanMessageException('予約宛名情報', '該当データがありません');
        }
        $rows = array_map(fn ($r) => array_diff_key($r, array_flip(self::HIDDEN)), $rows);

        return $this->report->csvResponse($rows, pathinfo($v['tpl'], PATHINFO_FILENAME), true);
    }
}
