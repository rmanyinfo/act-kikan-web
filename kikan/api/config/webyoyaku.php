<?php

/*
|--------------------------------------------------------------------------
| Web予約（現行 PHP＋Smarty のアクトWeb予約を作り直したもの）の設定
|--------------------------------------------------------------------------
| 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（土台）」
| 値は .env に書く。鍵・パスワードはソースに書かない（docs/開発ルール.md の 1-4）。
*/

return [

    // Web予約 DB（pgsql_web）への書き込み（パスワードの変更・再設定、申込の登録など）を許すか。
    // 既定は false（読むだけ）。基幹の KIKAN_ALLOW_WRITE とは別に切り替える。
    'allow_write' => (bool) env('WEBYOYAKU_ALLOW_WRITE', false),

    // パスワードの暗号化（現行 cmnFunc.php の encryptRJ256／decryptRJ256。Rijndael-256・CBC）の鍵と初期ベクトル。
    // 現行の Settings.php の CBF_KEY・CBF_IV と同じ値を .env に書く（どちらも 32 文字）。
    // 空のときは、ログイン・パスワードの変更／再設定は「暗号の鍵がありません」で止める。
    'crypt_key' => (string) env('WEBYOYAKU_CRYPT_KEY', ''),
    'crypt_iv'  => (string) env('WEBYOYAKU_CRYPT_IV', ''),

    // メール。既定は「送らずにログに書くだけ」（storage/logs/webyoyaku_mail-YYYYMMDD.log）。
    // 本当に送るのは WEBYOYAKU_MAIL_SEND=true のときだけ（送り方は Laravel の MAIL_* の設定）。
    'mail_send'   => (bool) env('WEBYOYAKU_MAIL_SEND', false),
    // 現行 Settings.php の ADMIN_EMAIL（差出人）。
    'admin_email' => (string) env('WEBYOYAKU_ADMIN_EMAIL', ''),
    // 現行 Settings.php の ADMIN_PRINT_EMAIL（研修交流センター申込を、決裁欄つきの HTML で印刷に回す宛先）。
    // 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（研修交流センター申込）」
    'admin_print_email' => (string) env('WEBYOYAKU_ADMIN_PRINT_EMAIL', ''),

    // ログインの有効時間（分）。現行は PHP のセッション・Cookie を 1 時間にしていた（Sessions.php）。
    'session_minutes' => (int) env('WEBYOYAKU_SESSION_MINUTES', 60),

    // 祝日・休館日の一覧（現行 holyday/holyday.csv・closingday.csv。1 行 1 日、YYYYMMDD）を置くフォルダ。
    // 既定は resources/webyoyaku/holyday（現行のファイルを写したもの）。現行と同じく、年が変わるときに足す。
    // 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（空き室・検索）」
    'holyday_dir' => (string) env('WEBYOYAKU_HOLYDAY_DIR', ''),

    // 連携バッチ（No.90〜93。php artisan webyoyaku:no090-res-update など）の設定
    // 2026-12-09 ふるやさん了承（12/8 の案 docs/web予約/バッチ/README.md）「連携バッチ5本を Laravel コマンドにする」
    //
    // No.90 の「予約システム緊急連絡」メールの宛先（現行 resupdateproc.ini の ml1。プリンターのメール印刷あて）。
    // 仮決め：空なら研修交流センター申込の印刷あて（WEBYOYAKU_ADMIN_PRINT_EMAIL）と同じにする（同じでよいかは要確認）。
    'batch_mail_to' => (string) env('WEBYOYAKU_BATCH_MAIL_TO', env('WEBYOYAKU_ADMIN_PRINT_EMAIL', '')),
    // routes/console.php のスケジュール（schedule:run）にバッチを載せるか。既定は false（載せない）。
    // 現行の exe（タスクスケジューラ）と両方が動くと二重に登録されるので、切り替えの日に現行のタスクを止めてから true にする。
    'batch_schedule' => (bool) env('WEBYOYAKU_BATCH_SCHEDULE', false),
    // 定時の時刻（routes/console.php）。2026-12-10 ふるやさん「.env で変えられるように」。
    // 既定は今の仮の時刻。本番の時刻と No.93（CusSyncProg）が今も動いているかは太田さん回答待ち（確認事項 Excel「Web予約用」W-1・W-2）。
    //   no090_every_min … No.90 を何分おきに動かすか（1〜59。60 を割り切れる数がよい：1・2・3・4・5・6・10・12・15・20・30）
    //   no092_at・no091_at・no093_at … 毎日動かす時刻（HH:MM。No.91 は No.92 のあとにする）
    //   no093_enabled … No.93 を載せるか（現行で動いていなければ false）
    // 形の正しくない値は既定に戻す（routes/console.php）。
    'batch_no090_every_min' => (int) env('WEBYOYAKU_BATCH_NO090_EVERY_MIN', 5),
    'batch_no092_at' => (string) env('WEBYOYAKU_BATCH_NO092_AT', '00:05'),
    'batch_no091_at' => (string) env('WEBYOYAKU_BATCH_NO091_AT', '00:10'),
    'batch_no093_at' => (string) env('WEBYOYAKU_BATCH_NO093_AT', '01:00'),
    'batch_no093_enabled' => (bool) env('WEBYOYAKU_BATCH_NO093_ENABLED', true),

];
