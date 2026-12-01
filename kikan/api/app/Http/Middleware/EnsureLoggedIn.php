<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * ログインしていないと使えない API に付ける
 *
 * 現行は、各画面の exe をメニューからログイン名・ログインIDの引数付きで起動していた。
 * Web版では、セッションにログイン中の人がいるかで判断する。
 * 2026-12-01 古屋さん依頼（共通部品①）
 */
class EnsureLoggedIn
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->session()->get('login_id') === null) {
            return response()->json([
                'messages' => [['title' => '統合メニュー', 'message' => 'ログインしてください。']],
                'focus'    => null,
            ], 401);
        }

        return $next($request);
    }
}
