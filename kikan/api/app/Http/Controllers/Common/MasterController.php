<?php

declare(strict_types=1);

namespace App\Http\Controllers\Common;

use App\Http\Controllers\Controller;
use App\Repositories\Common\MasterRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * コード・施設・部屋マスタの読込 API（どの画面からも使う共通部品）
 *
 *   GET /api/common/codes/{cdsyu}            コードマスタ（コード種別ごと。pass は返さない）
 *   GET /api/common/shisetu                  施設マスタ
 *   GET /api/common/heya?sisecd=&ymd=        部屋マスタ（使用日に合わせた部屋名・時間帯区分つき）
 *
 * 2026-12-01 古屋さん依頼（共通部品①：コード・施設・部屋マスタの読込）
 */
class MasterController extends Controller
{
    public function __construct(private readonly MasterRepository $repo)
    {
    }

    public function codes(string $cdsyu): JsonResponse
    {
        return response()->json(['rows' => $this->repo->codes($cdsyu)]);
    }

    public function shisetu(): JsonResponse
    {
        return response()->json(['rows' => $this->repo->shisetu()]);
    }

    public function heya(Request $request): JsonResponse
    {
        $v = $request->validate([
            'sisecd' => ['nullable', 'string', 'max:10'],
            // 使用日は yyyymmdd。省略したら今日（現行も画面の使用日の初期値は今日）
            'ymd' => ['nullable', 'regex:/^\d{8}$/'],
        ]);
        $ymd = isset($v['ymd']) ? (int) $v['ymd'] : (int) now()->format('Ymd');

        return response()->json([
            'ymd'  => $ymd,
            'rows' => $this->repo->heya((string) ($v['sisecd'] ?? ''), $ymd),
        ]);
    }
}
