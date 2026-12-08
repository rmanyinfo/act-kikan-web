<?php

declare(strict_types=1);

namespace App\Console\Commands\WebYoyaku;

use App\Services\WebYoyaku\Batch\BatchLog;
use App\Services\WebYoyaku\Batch\No091_092AkisuuService;

/**
 * No.92 空き状況前後更新（現行 ResInfCnvBAProc.exe）の入口
 *
 *   php artisan webyoyaku:no092-akisuu-shift [--dry-run] [--date=YYYYMMDD]
 *
 * 直前割引の空き室数を 1 日ずらす（今日以前を消し、7 日後を作る）。処理は No091_092AkisuuService::shift。
 * 2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」
 */
class No092AkisuuShift extends WebYoyakuBatchCommand
{
    use AkisuuDateOption;

    protected $signature = 'webyoyaku:no092-akisuu-shift {--dry-run : 読むだけ（何をするかをログに出す）}'
        . ' {--date= : 「今日」を変える（確かめる用。YYYYMMDD）}';

    protected $description = 'No.92 空き状況前後更新：直前割引の空き室数を 1 日ずらす（現行 ResInfCnvBAProc）';

    public function handle(No091_092AkisuuService $service): int
    {
        $today = $this->today();
        if ($today === null) {
            return self::FAILURE;
        }

        return $this->runBatch('No092', 'akisuu', 600, fn (BatchLog $log, bool $dry) => $service->shift($log, $dry, $today));
    }
}
