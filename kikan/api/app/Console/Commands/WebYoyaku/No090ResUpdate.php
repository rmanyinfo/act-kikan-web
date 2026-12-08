<?php

declare(strict_types=1);

namespace App\Console\Commands\WebYoyaku;

use App\Services\WebYoyaku\Batch\BatchLog;
use App\Services\WebYoyaku\Batch\No090ResUpdateService;

/**
 * No.90 Web予約基幹登録（現行 ResUpdateProc.exe）の入口
 *
 *   php artisan webyoyaku:no090-res-update [--dry-run]
 *
 * Web の申込・キャンセルの指示を基幹の予約に入れる。処理は No090ResUpdateService。
 * 2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」
 */
class No090ResUpdate extends WebYoyakuBatchCommand
{
    protected $signature = 'webyoyaku:no090-res-update {--dry-run : 読むだけ（何をするかをログに出す）}';

    protected $description = 'No.90 Web予約基幹登録：Web の申込・キャンセルの指示を基幹の予約に入れる（現行 ResUpdateProc）';

    public function handle(No090ResUpdateService $service): int
    {
        // ロックの期限は 1 時間（5 分おきに動かす前提。落ちてロックが残っても 1 時間で外れる）
        return $this->runBatch('No090', 'no090', 3600,
            fn (BatchLog $log, bool $dry) => $service->run($log, $dry, (int) now()->format('Ymd')));
    }
}
