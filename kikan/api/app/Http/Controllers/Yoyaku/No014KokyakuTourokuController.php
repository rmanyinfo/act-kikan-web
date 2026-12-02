<?php

declare(strict_types=1);

namespace App\Http\Controllers\Yoyaku;

use App\Http\Controllers\Controller;
use App\Repositories\Yoyaku\No014KokyakuTourokuRepository;
use App\Repositories\Yoyaku\No015KokyakuSyokaiRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * No.14 顧客登録（顧客情報登録。現行 Act.Yoyaku.KokyakuTouroku の FormKokyakuTouroku）
 *
 *   GET /api/yoyaku/no014/combos              業種・減免理由・担当者・留意区分
 *   GET /api/yoyaku/no014/kokyaku?kokcd=      顧客の読込（読込ボタン）。顧客情報と連絡者
 *
 * 今回は詳細表示まで（読むだけ）。登録・更新はまだ作らない。
 * 現行の読込は Web 予約側の web_kokyaku のパスワードも読んで復号していたが、Web版では読まない。
 * 2026-12-02 古屋さん依頼「顧客（登録・照会）を作る」
 */
class No014KokyakuTourokuController extends Controller
{
    public function __construct(
        private readonly No014KokyakuTourokuRepository $repo,
        private readonly No015KokyakuSyokaiRepository $combo,
    ) {
    }

    public function combos(): JsonResponse
    {
        return response()->json([
            'gyo'   => $this->repo->codeList('GYOCD'),
            'genm'  => $this->repo->codeList('GENMCD'),
            'tanto' => $this->combo->tantoCombo(),
            'ryu'   => $this->combo->ryuCombo(),
        ]);
    }

    public function show(Request $request): JsonResponse
    {
        $v = $request->validate(['kokcd' => ['required', 'string', 'max:20']]);
        $kokcd = trim($v['kokcd']);

        // 現行 ReadShori：数字でなければ「顧客CDが正しくありません。」、数字なら左0埋め6桁・半角
        $narrow = mb_convert_kana($kokcd, 'n');
        if (! preg_match('/^\d+$/', $narrow)) {
            return response()->json(['messages' => [['title' => '警告', 'message' => '顧客CDが正しくありません。']], 'focus' => 'kokcd'], 422);
        }
        $kokcd = str_pad($narrow, 6, '0', STR_PAD_LEFT);

        $kokyaku = $this->repo->kokyaku($kokcd);
        if ($kokyaku === null) {
            return response()->json(['messages' => [['title' => '顧客情報', 'message' => '顧客情報が見つかりません。']], 'focus' => 'kokcd', 'kokcd' => $kokcd], 404);
        }

        return response()->json([
            'kokcd'   => $kokcd,
            'kokyaku' => $kokyaku,
            'tanto'   => $this->repo->tanto($kokcd),
            // 2026-12-02 古屋さん依頼「No.14 顧客登録の残りを作る」：現行 ReadShori のあとに読んでいたもの
            'ihan'    => $this->repo->ihan($kokcd),
            'rireki'  => $this->repo->yoyakuRireki($kokcd),
            'seikyu'  => $this->repo->seikyuRireki($kokcd),
            'alert'   => $this->repo->alert($kokcd),
            'azukin'  => $this->repo->azukin($kokcd),
        ]);
    }
}
