<?php

return [

    'default' => env('FILESYSTEM_DISK', 'local'),

    // storage の中身を URL（/storage/...）で配らないよう、serve は false にしておく。
    // 2026-12-01 古屋さん依頼『先にWeb版の土台（React＋Laravel、ログイン・メニュー）を作ってください』
    'disks' => [
        'local' => [
            'driver' => 'local',
            'root'   => storage_path('app/private'),
            'serve'  => false,
            'throw'  => false,
        ],
    ],

];
