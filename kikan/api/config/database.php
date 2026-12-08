<?php

return [

    'default' => env('DB_CONNECTION', 'pgsql'),

    'connections' => [

        // 現行の基幹DB（actdb2026）。接続ユーザーは act_app（現行アプリと同じ MD5 認証のユーザー）。
        // パスワードは .env の DB_PASSWORD にだけ書く（Git には入れない）。
        // 2026-12-01 古屋さん依頼『先にWeb版の土台（React＋Laravel、ログイン・メニュー）を作ってください』
        'pgsql' => [
            'driver'         => 'pgsql',
            'host'           => env('DB_HOST', '127.0.0.1'),
            'port'           => env('DB_PORT', '5432'),
            'database'       => env('DB_DATABASE', 'actdb2026'),
            'username'       => env('DB_USERNAME', 'act_app'),
            'password'       => env('DB_PASSWORD', ''),
            'charset'        => 'utf8',
            'prefix'         => '',
            'prefix_indexes' => true,
            'search_path'    => 'public',
            'sslmode'        => 'prefer',
        ],

        // Web予約の DB（web_actdb2022）。当面は基幹とは別の DB のまま使う。
        // 書き込みは config/webyoyaku.php の allow_write（.env の WEBYOYAKU_ALLOW_WRITE）で止める。
        // 指定がなければ、基幹と同じサーバー・ユーザーにつなぐ（パスワードは .env にだけ書く）。
        // 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（土台）」
        'pgsql_web' => [
            'driver'         => 'pgsql',
            'host'           => env('WEB_DB_HOST', env('DB_HOST', '127.0.0.1')),
            'port'           => env('WEB_DB_PORT', env('DB_PORT', '5432')),
            'database'       => env('WEB_DB_DATABASE', 'web_actdb2022_kakuu'),
            'username'       => env('WEB_DB_USERNAME', env('DB_USERNAME', 'act_app')),
            'password'       => env('WEB_DB_PASSWORD', env('DB_PASSWORD', '')),
            'charset'        => 'utf8',
            'prefix'         => '',
            'prefix_indexes' => true,
            'search_path'    => 'public',
            'sslmode'        => 'prefer',
        ],

    ],

    'migrations' => [
        'table' => 'migrations',
        'update_date_on_publish' => true,
    ],

];
