<?php

declare(strict_types=1);

namespace App\Console\Commands\WebYoyaku;

use App\Services\WebYoyaku\Batch\BatchLog;
use App\Services\WebYoyaku\Batch\No091_092AkisuuService;

/**
 * No.91 空き状況更新（現行 ResInfCnvProc.exe）の入口
 *
 *   php artisan webyoyaku:no091-akisuu-rebuild [--dry-run] [--date=YYYYMMDD]
 *
 * 直前割引の空き室数（明日〜7 日後）を基幹の予約状況から作り直す。処理は No091_092AkisuuService::rebuild。
 * No.92 と同じ表を作るので、ロックは No.92 と同じ名前（akisuu）。
 * 2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」
 */
class No091AkisuuRebuild extends WebYoyakuBatchCommand
{
    use AkisuuDateOption;

    protected $signature = 'webyoyaku:no091-akisuu-rebuild {--dry-run : 読むだけ（何をするかをログに出す）}'
        . ' {--date= : 「今日」を変える（確かめる用。YYYYMMDD）}';

    protected $description = 'No.91 空き状況更新：直前割引の空き室数（明日〜7 日後）を作り直す（現行 ResInfCnvProc）';

    public function handle(No091_092AkisuuService $service): int
    {
        $today = $this->today();
        if ($today === null) {
            return self::FAILURE;
        }

        return $this->runBatch('No091', 'akisuu', 600, fn (BatchLog $log, bool $dry) => $service->rebuild($log, $dry, $today));
    }
}
