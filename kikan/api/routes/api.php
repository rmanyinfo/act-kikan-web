<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Common\MasterController;
use App\Http\Middleware\EnsureLoggedIn;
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

// 共通部品①：コード・施設・部屋マスタの読込（ログインが必要。読むだけ）
// 2026-12-01 古屋さん依頼（共通部品①）
Route::prefix('common')->middleware(EnsureLoggedIn::class)->group(function () {
    Route::get('/codes/{cdsyu}', [MasterController::class, 'codes'])->where('cdsyu', '[A-Za-z0-9_]{1,6}');
    Route::get('/shisetu', [MasterController::class, 'shisetu']);
    Route::get('/heya', [MasterController::class, 'heya']);

    // 共通部品②の動作確認用サンプル（コード一覧の帳票出力）
    // 2026-12-01 古屋さん依頼「共通部品②」
    Route::post('/sample/codes/output', [\App\Http\Controllers\Common\ReportSampleController::class, 'output']);
});
