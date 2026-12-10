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
| ・時刻は .env で変えられる（config/webyoyaku.php の batch_no09x_*。2026-12-10）。既定は仮の時刻：
|   No.90 は 5 分おき、No.92 は毎日 00:05、No.91 は 00:10（No.92 のあとに作り直す）、No.93 は 01:00。
|   本番の時刻と No.93 を動かすかは太田さん回答待ち（docs/web予約/バッチ/README.md）。
| ・重ねて動かさないのはコマンドの中のロックでも見ている（withoutOverlapping は念のため）。
*/
if (config('webyoyaku.batch_schedule')) {
    // 時刻（HH:MM）の形が正しくなければ既定に戻す（書き間違いでスケジュール全体が止まらないように）
    $at = function (string $key, string $default): string {
        $v = trim((string) config('webyoyaku.' . $key, $default));
        return preg_match('/^([01]?\d|2[0-3]):[0-5]\d$/', $v) === 1 ? $v : $default;
    };
    // No.90 の間隔（分）。1〜59 の外なら既定の 5 分
    $every = (int) config('webyoyaku.batch_no090_every_min', 5);
    if ($every < 1 || $every > 59) {
        $every = 5;
    }

    Schedule::command('webyoyaku:no090-res-update')->cron("*/{$every} * * * *")->withoutOverlapping(60);
    Schedule::command('webyoyaku:no092-akisuu-shift')->dailyAt($at('batch_no092_at', '00:05'))->withoutOverlapping(30);
    Schedule::command('webyoyaku:no091-akisuu-rebuild')->dailyAt($at('batch_no091_at', '00:10'))->withoutOverlapping(30);
    if (config('webyoyaku.batch_no093_enabled', true)) {
        Schedule::command('webyoyaku:no093-kokyaku-sync')->dailyAt($at('batch_no093_at', '01:00'))->withoutOverlapping(60);
    }
}
