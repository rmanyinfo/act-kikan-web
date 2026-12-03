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

    /**
     * 1 回の処理に使ってよい時間の下限（秒）。
     * 2026-12-04 古屋さん依頼「確認を深める」：NASB の php.ini（php.ini-production）は max_execution_time = 30。
     * Windows では DB を待つ時間も数えるので、No.32 予約状況一覧表の受付日 1 年分（約 60 秒）などが途中で止まる。
     * 開発用 PC（XAMPP の 120）・Apache の ProxySet timeout=120 と同じにそろえる。php.ini は変えない。
     * もっと長くしているもの（No.50・62・95 の set_time_limit）は、あとから呼ぶのでそちらが効く。
     */
    private const MIN_SECONDS = 120;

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
        $t = (int) ini_get('max_execution_time');
        if ($t > 0 && $t < self::MIN_SECONDS) {
            set_time_limit(self::MIN_SECONDS);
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
