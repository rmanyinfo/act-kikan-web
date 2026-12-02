<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

/*
 * 本番（社内サーバー）の配信：ビルド済みの画面（kikan/web の npm run build の結果）を Laravel から出す。
 *
 *   deploy\サーバー更新.bat が web\dist の中身を api\public に写す（index.html は spa.html という名前にする）。
 *   画面の行き先は #/… なので、ここで返すのは「/」の1つだけでよい。
 *   開発（Vite の開発サーバー）では使わない。spa.html が無いときは、作り方を出す。
 *
 * 2026-12-02 古屋さん依頼「社内サーバーに Web 版を載せて太田さんが見られるようにする」
 */
Route::get('/', function () {
    $spa = public_path('spa.html');
    if (! is_file($spa)) {
        return response(
            '画面がまだビルドされていません。deploy\\サーバー更新.bat（または deploy\\画面ビルド.bat）を実行してください。',
            503,
            ['Content-Type' => 'text/plain; charset=UTF-8']
        );
    }

    // 画面を作り直したあとに古い画面が残らないよう、HTML はキャッシュさせない（assets はファイル名が毎回変わる）
    return response()->file($spa, ['Content-Type' => 'text/html; charset=UTF-8', 'Cache-Control' => 'no-cache']);
});
