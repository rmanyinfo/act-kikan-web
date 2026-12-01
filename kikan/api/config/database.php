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

    ],

    'migrations' => [
        'table' => 'migrations',
        'update_date_on_publish' => true,
    ],

];
