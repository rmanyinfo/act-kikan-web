<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * 使ってよいメモリの下限（バイト）。
     * 2026-12-04 古屋さん依頼「確認を深める」：NASB の php.ini は php.ini-production を写したもの（memory_limit = 128M）。
     * 帳票（Excel テンプレートへの差し込み・印刷の画面）には 1 回で 200MB ほど使うもの（No.43 実績集計の 3 か月分など）があり、
     * 128M では途中で止まる。確かめてきた開発用 PC（XAMPP の 512M）と同じにそろえる。php.ini は変えない。
     */
    private const MIN_MEMORY = 512 * 1024 * 1024;

    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $cur = (string) ini_get('memory_limit');
        if ($cur !== '-1' && self::toBytes($cur) < self::MIN_MEMORY) {
            ini_set('memory_limit', '512M');
        }
    }

    /** php.ini の書き方（128M・1G など）をバイトにする */
    private static function toBytes(string $v): int
    {
        $n = (int) $v;

        return match (strtoupper(substr(trim($v), -1))) {
            'G' => $n * 1024 * 1024 * 1024,
            'M' => $n * 1024 * 1024,
            'K' => $n * 1024,
            default => $n,
        };
    }
}
