<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Web管理（職員用。No.134〜137）の API に付ける：Web管理にログインしていないと使えない
 *
 * 現行は $_SESSION['MN'] があるかで見ていた（無ければ ../manage/ へ）。利用者のログイン（$_SESSION['AD']）とは別。
 * Web版は Laravel のセッションの webyoyaku.MN に入れる。最後に使ってから config('webyoyaku.session_minutes') 分（既定 60。
 * 現行の Sessions.php の 1 時間）たったら、ログインしていない扱いにする。
 * 2026-12-08 ふるやさん依頼「止めてた対応やって」（Web管理 MN0001〜MN0004 を移す）
 */
class EnsureWebKanriLoggedIn
{
    public const KEY = 'webyoyaku.MN';

    public function handle(Request $request, Closure $next): Response
    {
        if (! self::check($request)) {
            return response()->json([
                'messages' => [['title' => 'エラー', 'message' => 'ログインしてください。']],
                'focus'    => null,
                'login'    => false,
            ], 401);
        }

        return $next($request);
    }

    /** ログイン中か（期限切れなら消して false）。使ったので時刻を更新する */
    public static function check(Request $request): bool
    {
        $mn = $request->session()->get(self::KEY);
        if (! is_array($mn)) {
            return false;
        }
        $limit = max(1, (int) config('webyoyaku.session_minutes')) * 60;
        if (time() - (int) ($mn['last'] ?? 0) > $limit) {
            $request->session()->forget(self::KEY);

            return false;
        }
        $request->session()->put(self::KEY . '.last', time());

        return true;
    }
}
