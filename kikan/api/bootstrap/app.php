<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // ログイン状態を Laravel のセッション（Cookie）で持つため、
        // API のルートにもセッションと CSRF 対策のミドルウェアを付ける。
        // 画面は Vite の開発サーバーから /api をプロキシして呼ぶので、同じオリジン扱いになり CORS は不要。
        // 2026-12-01 古屋さん依頼『先にWeb版の土台（React＋Laravel、ログイン・メニュー）を作ってください』
        $middleware->api(prepend: [
            \Illuminate\Cookie\Middleware\EncryptCookies::class,
            \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
            \Illuminate\Session\Middleware\StartSession::class,
            \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
        ]);

        // オペレーターIDの前後の空白は、現行どおり（VB の Trim＝半角スペースだけ）コントローラで取るので、
        // Laravel 標準の空白取り（タブ・改行なども取る）はかけない。パスワードは Laravel 標準でも対象外。
        $middleware->trimStrings(except: ['loginId']);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // DB のエラーは、現行と同じタイトル・文言で返す（中身はログだけ）。
        // 画面は messages を現行の MessageBox と同じ形で出す。
        // 2026-12-01 古屋さん依頼（共通部品①：DBアクセスの決まり）
        $exceptions->render(function (\App\Exceptions\DbException $e) {
            return response()->json(['messages' => [$e->toMessage()], 'focus' => null], 500);
        });
        // 書き込みを止めている環境で、登録・更新・削除が呼ばれたとき
        // 2026-12-01 古屋さん依頼「見本画面（マスタメンテ1画面）」
        $exceptions->render(function (\App\Repositories\Common\WriteDisabledException $e) {
            return response()->json(['messages' => [['title' => '書き込み停止中', 'message' => $e->getMessage()]], 'focus' => null], 403);
        });
    })->create();
