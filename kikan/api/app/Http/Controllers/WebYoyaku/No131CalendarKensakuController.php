<?php

declare(strict_types=1);

namespace App\Http\Controllers\WebYoyaku;

use App\Services\WebYoyaku\Kensaku\KensakuService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * No.131 CA0001 カレンダーから検索（日・区分を選び、使える施設を出す）。ログイン不要。
 * 現行：calendar/index.php → CA0001/default.php、calendar/js/calendar.js
 * 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（空き室・検索）」
 */
class No131CalendarKensakuController extends WebYoyakuController
{
    private const APN = ['Z', 'A', 'P', 'N', 'AP', 'PN'];

    public function __construct(private readonly KensakuService $service)
    {
    }

    public function init(): JsonResponse
    {
        return response()->json($this->service->ca0001Init());
    }

    public function search(Request $request): JsonResponse
    {
        $y = (int) $request->input('from_year');
        $m = (int) $request->input('from_month');
        $d = (int) $request->input('from_day');
        $apn = $this->str($request, 'apn');
        if ($y === 0) {
            // 現行：日の指定がなければ今日
            [$y, $m, $d] = [(int) date('Y'), (int) date('n'), (int) date('j')];
        }
        if (! checkdate($m, $d, $y) || ! in_array($apn, self::APN, true)) {
            return $this->alert('日にち及び区分を選択してください。');
        }

        return response()->json($this->service->ca0001Search($y, $m, $d, $apn));
    }
}
