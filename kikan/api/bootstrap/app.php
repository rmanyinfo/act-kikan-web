<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        // 本番でビルド済みの画面を「/」で出す（routes/web.php）。2026-12-02 古屋さん依頼「社内サーバーに載せる」
        web: __DIR__ . '/../routes/web.php',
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
        $middleware->trimStrings(except: [
            'loginId',
            // No.14 顧客登録の登録/更新：現行は入力の前後の空白を取らずに書いていた。
            // また、顧客備考は「読込のときの値」と DB の値を完全一致で比べるので、空白を取ると比較がずれる
            // 2026-12-02 古屋さん依頼「No.14 顧客登録の残りを作る」
            fn (\Illuminate\Http\Request $r) => $r->is('api/yoyaku/no014/*'),
            // Web予約：現行は入力の前後を取るかどうかを項目ごとに決めていた（ID・カナ・メールは trim、新しいパスワードは取らない）。
            // コントローラで現行どおりに扱うので、Laravel 標準の空白取りはかけない
            // 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（ログイン・パスワード）」
            fn (\Illuminate\Http\Request $r) => $r->is('api/webyoyaku/*'),
        ]);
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
        // 現行の MessageBox と同じタイトル・文言で止めるとき（例：採番の重複）
        // 2026-12-02 古屋さん依頼「No.14 顧客登録の残りを作る」
        $exceptions->render(function (\App\Exceptions\KikanMessageException $e) {
            return response()->json(['messages' => [['title' => $e->title, 'message' => $e->getMessage()]], 'focus' => $e->focus], $e->status);
        });
        // 送った値の形が合わない（422）とき、画面に「サーバーでエラーが発生しました（422）」だけが出て、どの値か分からなかった。
        // 項目の名前をメッセージに入れ、ログにも残す（値は残さない）。Laravel 標準の message・errors もそのまま返す。
        // 2026-12-09 太田さんの動作検証（施設予約で「サーバーでエラーが発生しました(422)」）
        $exceptions->render(function (\Illuminate\Validation\ValidationException $e, \Illuminate\Http\Request $r) {
            if (!$r->is('api/*') || $r->is('api/webyoyaku/*')) {
                return null;
            }
            $fields = array_keys($e->errors());
            \Illuminate\Support\Facades\Log::warning('入力の形が合わない（422）', ['path' => $r->path(), 'method' => $r->method(), 'fields' => $fields]);

            return response()->json([
                'messages' => [['title' => '入力エラー', 'message' => '送った値の形が正しくありません（項目：' . implode('・', $fields) . '）。入力を確かめて、もう一度操作してください。']],
                'focus' => null,
                'message' => $e->getMessage(),
                'errors' => $e->errors(),
            ], $e->status);
        });
    })->create();
