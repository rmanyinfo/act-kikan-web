<?php

return [

    'name'   => env('APP_NAME', 'ActKikanApi'),
    'env'    => env('APP_ENV', 'local'),
    'debug'  => (bool) env('APP_DEBUG', false),
    'url'    => env('APP_URL', 'http://localhost:8000'),

    'timezone' => 'Asia/Tokyo',
    'locale'   => 'ja',
    'fallback_locale' => 'en',
    'faker_locale'    => 'ja_JP',

    'key'    => env('APP_KEY'),
    'cipher' => 'AES-256-CBC',

    'maintenance' => [
        'driver' => 'file',
    ],

];
