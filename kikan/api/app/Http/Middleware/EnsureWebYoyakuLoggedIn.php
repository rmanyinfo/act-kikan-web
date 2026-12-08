<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Web予約の利用者がログインしていないと使えない API に付ける
 *
 * 現行は $_SESSION['AD'] があるかで見ていた（AD0001/default.php など）。セッションは 1 時間（Sessions.php）。
 * Web版は、Laravel のセッションの webyoyaku.AD に同じ値を持つ。最後に使ってから
 * config('webyoyaku.session_minutes') 分（既定 60）たったら、ログインしていない扱いにする。
 * 基幹（職員）のログイン（login_id）とは別の入れ物なので、互いに影響しない。
 *
 * 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（土台）」
 */
class EnsureWebYoyakuLoggedIn
{
    public const KEY = 'webyoyaku.AD';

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
        $ad = $request->session()->get(self::KEY);
        if (! is_array($ad)) {
            return false;
        }
        $limit = max(1, (int) config('webyoyaku.session_minutes')) * 60;
        if (time() - (int) ($ad['last'] ?? 0) > $limit) {
            $request->session()->forget(self::KEY);

            return false;
        }
        $request->session()->put(self::KEY . '.last', time());

        return true;
    }
}
