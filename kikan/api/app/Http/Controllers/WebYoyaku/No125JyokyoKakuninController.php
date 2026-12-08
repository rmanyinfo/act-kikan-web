<?php

declare(strict_types=1);

namespace App\Http\Controllers\WebYoyaku;

use App\Exceptions\DbException;
use App\Http\Middleware\EnsureWebYoyakuLoggedIn;
use App\Services\WebYoyaku\JyokyoKakunin\JyokyoKakuninService;
use App\Services\WebYoyaku\Moushikomi\MoushikomiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * No.125〜127 予約状況確認・キャンセル申込（ログインが要る。ルートに EnsureWebYoyakuLoggedIn を付ける）
 *   /no125/list    ST0001 利用者の申込の一覧
 *   /no126/init    ST0002 選んだものの確認と、二重送信を防ぐ合言葉（トークン）
 *   /no127/regist  ST0003 キャンセル・停止を受け付ける（web_mousikomi のステータスを変え、web_siji に足す。メールは既定ではログだけ）
 * 選んだ申込は「wentymd-wenthms-wno」のキーの配列で受け取る（現行は assign_cancel[wentymd][wenthms][wno]=on）。
 * 現行：status/index.php → shared/modules/actions/ST0001〜ST0003、status/js/status.js
 *
 * 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（直前割引予約・予約状況）」
 */
class No125JyokyoKakuninController extends WebYoyakuController
{
    private const TOKEN_KEY = 'webyoyaku.ST_TOKEN';

    public function __construct(private readonly JyokyoKakuninService $service)
    {
    }

    public function list(Request $request): JsonResponse
    {
        return response()->json(['rows' => $this->service->list($this->kokcd($request))]);
    }

    public function confirm(Request $request): JsonResponse
    {
        $assign = $this->keys($request->input('assign'));
        $stop = $this->keys($request->input('stop'));
        // 現行は画面（status.js）で止めていた。API でも同じ文言で止める
        if ($assign === [] && $stop === []) {
            return $this->alert('少なくとも一つは選択してください。。');
        }
        $rows = $this->service->confirm($this->kokcd($request), $assign, $stop);

        $tkn = Str::random(40);
        $request->session()->put(self::TOKEN_KEY, $tkn);

        return response()->json(['rows' => $rows, 'tkn' => $tkn]);
    }

    public function regist(Request $request): JsonResponse
    {
        $tkn = $this->str($request, 'tkn');
        $saved = (string) $request->session()->pull(self::TOKEN_KEY, '');
        if ($saved === '' || ! hash_equals($saved, $tkn)) {
            return $this->errorPage('当画面のリロードは許可されていません。');
        }
        $ad = (array) $request->session()->get(EnsureWebYoyakuLoggedIn::KEY);

        try {
            $r = $this->service->regist($this->keys($request->input('assign')), $this->keys($request->input('stop')), $ad);
        } catch (DbException) {
            return $this->errorPage('データベースの更新に失敗しました(001)');
        }
        if ($r === 'lock') {
            return $this->errorPage(MoushikomiService::LOCK_MESSAGE);
        }

        return response()->json(['result' => $r]);
    }

    private function kokcd(Request $request): string
    {
        return (string) (((array) $request->session()->get(EnsureWebYoyakuLoggedIn::KEY))['uid'] ?? '');
    }

    /** @return list<string> 「数字-数字-数字」のキーだけ（重なりは除く） */
    private function keys(mixed $v): array
    {
        $out = [];
        foreach (is_array($v) ? $v : [] as $k) {
            if (is_string($k) && preg_match('/^\d{1,8}-\d{1,6}-\d{1,4}$/', $k) && ! in_array($k, $out, true)) {
                $out[] = $k;
            }
        }

        return $out;
    }
}
