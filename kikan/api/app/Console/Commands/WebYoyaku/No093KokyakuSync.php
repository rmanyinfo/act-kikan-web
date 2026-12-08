<?php

declare(strict_types=1);

namespace App\Console\Commands\WebYoyaku;

use App\Services\WebYoyaku\Batch\BatchLog;
use App\Services\WebYoyaku\Batch\No093KokyakuSyncService;

/**
 * No.93 顧客同期（現行 CusSyncProg.exe）の入口
 *
 *   php artisan webyoyaku:no093-kokyaku-sync [--dry-run]
 *
 * 基幹の顧客を Web予約の会員に足す・直す・消す。処理は No093KokyakuSyncService。
 * 2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」
 */
class No093KokyakuSync extends WebYoyakuBatchCommand
{
    protected $signature = 'webyoyaku:no093-kokyaku-sync {--dry-run : 読むだけ（何をするかをログに出す）}';

    protected $description = 'No.93 顧客同期：基幹の顧客を Web予約の会員に合わせる（現行 CusSyncProg）';

    public function handle(No093KokyakuSyncService $service): int
    {
        return $this->runBatch('No093', 'no093', 3600, fn (BatchLog $log, bool $dry) => $service->run($log, $dry));
    }
}
