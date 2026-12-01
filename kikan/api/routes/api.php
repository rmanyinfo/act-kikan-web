<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API ルーティング
|--------------------------------------------------------------------------
| 土台の段階では、ログイン・ログアウト・ログイン中の人の確認だけ。
| DB は読むだけ（書き込みはまだ実装しない）。
| 2026-12-01 古屋さん依頼『先にWeb版の土台（React＋Laravel、ログイン・メニュー）を作ってください』
*/

// 疎通確認（DBには触らない）
Route::get('/health', fn () => ['status' => 'ok', 'time' => now()->toDateTimeString()]);

Route::prefix('auth')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/logout', [AuthController::class, 'logout']);
});
