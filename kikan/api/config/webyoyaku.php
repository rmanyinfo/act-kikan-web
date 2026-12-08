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

];
