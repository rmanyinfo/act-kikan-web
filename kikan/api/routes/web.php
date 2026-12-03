<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

/*
 * 社内サーバー（NASB。テストサーバー）での配信：ビルド済みの画面（kikan/web の npm run build の結果）を Laravel から出す。
 *
 *   kikan\4_リリース作成.bat（NASB 用の zip）と kikan\3_画面ビルド.bat（開発用 PC の Apache 用）が web\dist の中身を api\public に写す（index.html は spa.html という名前にする）。
 *   2026-12-03 bat のフォルダ整理で名前と置き場所を直した
 *   画面の行き先は #/… なので、ここで返すのは「/」の1つだけでよい。
 *   開発（Vite の開発サーバー）では使わない。spa.html が無いときは、作り方を出す。
 *
 * 2026-12-02 古屋さん依頼「社内サーバーに Web 版を載せて太田さんが見られるようにする」
 */
Route::get('/', function () {
    $spa = public_path('spa.html');
    if (! is_file($spa)) {
        return response(
            '画面がまだビルドされていません。開発用 PC なら kikan\\3_画面ビルド.bat、社内サーバーなら kikan\\4_リリース作成.bat の zip で サーバー更新.bat を実行してください。',
            503,
            ['Content-Type' => 'text/plain; charset=UTF-8']
        );
    }

    // 画面を作り直したあとに古い画面が残らないよう、HTML はキャッシュさせない（assets はファイル名が毎回変わる）
    return response()->file($spa, ['Content-Type' => 'text/html; charset=UTF-8', 'Cache-Control' => 'no-cache']);
});
