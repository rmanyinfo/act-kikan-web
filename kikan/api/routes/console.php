<?php

use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| 定時に動かすコマンド（php artisan schedule:run を 1 分おきに動かすと、ここに書いた時刻に動く）
|--------------------------------------------------------------------------
| Web予約の連携バッチ（No.90〜93。現行は Web管理バッチ他の exe をサーバーのタスクスケジューラで動かしている）。
| 2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」
|
| ・.env の WEBYOYAKU_BATCH_SCHEDULE=true のときだけ載せる（既定は載せない）。
|   現行の exe と両方が動くと二重に登録されるので、切り替えの日に現行のタスクを止めてから true にする。
| ・時刻は仮（現行のタスクスケジューラの設定が分かったら合わせる。docs/web予約/バッチ/README.md）。
|   No.92（1 日ずらす）のあとに No.91（作り直す）が動くようにしている。
| ・重ねて動かさないのはコマンドの中のロックでも見ている（withoutOverlapping は念のため）。
*/
if (config('webyoyaku.batch_schedule')) {
    Schedule::command('webyoyaku:no090-res-update')->everyFiveMinutes()->withoutOverlapping(60);
    Schedule::command('webyoyaku:no092-akisuu-shift')->dailyAt('00:05')->withoutOverlapping(30);
    Schedule::command('webyoyaku:no091-akisuu-rebuild')->dailyAt('00:10')->withoutOverlapping(30);
    Schedule::command('webyoyaku:no093-kokyaku-sync')->dailyAt('01:00')->withoutOverlapping(60);
}
