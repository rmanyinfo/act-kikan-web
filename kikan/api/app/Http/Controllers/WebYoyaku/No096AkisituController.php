<?php

declare(strict_types=1);

namespace App\Http\Controllers\WebYoyaku;

use App\Services\WebYoyaku\Kensaku\KensakuService;
use Illuminate\Http\JsonResponse;

/**
 * No.96 TP0001 空き室情報（トップ。ログイン不要）
 * 現行：index.php → shared/modules/actions/TP0001/default.php、TP0001.tpl（古い作りの css：style.css・top.css）
 * 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（空き室・検索）」
 */
class No096AkisituController extends WebYoyakuController
{
    public function __construct(private readonly KensakuService $service)
    {
    }

    public function init(): JsonResponse
    {
        return response()->json(['rows' => $this->service->tp0001()]);
    }
}
