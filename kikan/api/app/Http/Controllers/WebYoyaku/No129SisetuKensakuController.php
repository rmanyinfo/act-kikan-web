<?php

declare(strict_types=1);

namespace App\Http\Controllers\WebYoyaku;

use App\Http\Middleware\EnsureWebYoyakuLoggedIn;
use App\Services\WebYoyaku\Common\WebSettings;
use App\Services\WebYoyaku\Kensaku\KensakuService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * No.129 SE0001 施設名から検索（年月・施設を選ぶ）・No.130 SE0002 検索結果（予約状況カレンダー）。ログイン不要。
 * 現行：search/index.php → SE0001/default.php・SE0002/default.php、search/js/search.js
 *   ・施設は 6 か所まで（画面でチェック。現行の LIMIT_ROOM_NUM＝5 のチェックは文言を作るだけで止めていなかった）
 *   ・ログイン中なら、続けての予約の制限（$TBL_PROHIB_NO）を見る（現行は $_SESSION['AD']['uid']）
 * 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（空き室・検索）」
 */
class No129SisetuKensakuController extends WebYoyakuController
{
    public function __construct(private readonly KensakuService $service)
    {
    }

    public function init(): JsonResponse
    {
        return response()->json($this->service->se0001Init());
    }

    public function search(Request $request): JsonResponse
    {
        $instchk = array_values(array_filter(
            (array) $request->input('instchk', []),
            static fn ($v) => is_string($v) && array_key_exists($v, WebSettings::INST),
        ));
        if ($instchk === []) {
            return $this->alert('少なくとも１つの施設を選択してください。');
        }
        $year = (int) $request->input('year');
        $month = (int) $request->input('month');
        if ($year < 2000 || $year > 2100 || $month < 1 || $month > 12) {
            return $this->alert('年月を選択してください。');
        }
        $clientcd = null;
        if (EnsureWebYoyakuLoggedIn::check($request)) {
            $clientcd = (string) ($request->session()->get(EnsureWebYoyakuLoggedIn::KEY . '.uid') ?? '');
        }

        return response()->json($this->service->se0002($year, $month, $instchk, $clientcd));
    }
}
