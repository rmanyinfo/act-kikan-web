<?php

declare(strict_types=1);

namespace App\Http\Controllers\Yoyaku;

use App\Http\Controllers\Controller;
use App\Repositories\Yoyaku\No015KokyakuSyokaiRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * No.15 顧客照会（現行 Act.Yoyaku.KokyakuSyokai の FormKokyakuSyokai）
 *
 *   GET /api/yoyaku/no015/combos   留意区分・担当者のコンボ
 *   GET /api/yoyaku/no015/search   検索（条件は現行の検索条件設定と同じ）
 *
 * 2026-12-02 古屋さん依頼「顧客（登録・照会）を作る」
 */
class No015KokyakuSyokaiController extends Controller
{
    public function __construct(private readonly No015KokyakuSyokaiRepository $repo)
    {
    }

    public function combos(): JsonResponse
    {
        return response()->json([
            'ryu'   => $this->repo->ryuCombo(),
            'tanto' => $this->repo->tantoCombo(),
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        // 桁数は現行の画面の MaxLength に合わせる（顧客名 60、氏名 20、留意区分 2、担当者 5）
        $v = $request->validate([
            'kokcd'  => ['nullable', 'string', 'max:20'],
            'kokpst' => ['nullable', 'string', 'max:20'],
            'kokkj'  => ['nullable', 'string', 'max:60'],
            'ryucd'  => ['nullable', 'string', 'max:2'],
            'tanto'  => ['nullable', 'regex:/^\d{1,5}$/'],
            'jiko'   => ['nullable', 'in:0,1'],
            'mode'   => ['required', 'in:dai,ren'],
            'name'   => ['nullable', 'string', 'max:20'],
            'tel'    => ['nullable', 'string', 'max:30'],
        ]);

        $rows = $this->repo->search([
            'kokcd'  => (string) ($v['kokcd'] ?? ''),
            'kokpst' => (string) ($v['kokpst'] ?? ''),
            'kokkj'  => (string) ($v['kokkj'] ?? ''),
            'ryucd'  => (string) ($v['ryucd'] ?? ''),
            // 現行：CInt(担当者コード)。「全て」は条件なし
            'tanto'  => isset($v['tanto']) ? (int) $v['tanto'] : null,
            'jiko'   => ($v['jiko'] ?? '0') === '1',
            'mode'   => $v['mode'],
            'name'   => (string) ($v['name'] ?? ''),
            'tel'    => (string) ($v['tel'] ?? ''),
        ]);

        return response()->json(['rows' => $rows]);
    }
}
