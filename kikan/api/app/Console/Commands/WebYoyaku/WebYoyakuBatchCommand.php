<?php

declare(strict_types=1);

namespace App\Console\Commands\WebYoyaku;

use App\Services\WebYoyaku\Batch\BatchRunner;
use Illuminate\Console\Command;

/**
 * 連携バッチ（No.90〜93）のコマンドの共通の型
 *
 * コマンドは入口だけ（引数を受けて Service を呼ぶ）。重ねて動かさない・dry-run・ログは BatchRunner が持つ。
 * 終わったら、この回のログの行を画面にも出す。
 * 戻り値：0＝終わった（前の回が動いていて何もしなかったときも 0）、1＝途中で止まった。
 *
 * 2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」
 */
abstract class WebYoyakuBatchCommand extends Command
{
    /**
     * @param callable(\App\Services\WebYoyaku\Batch\BatchLog, bool): void $fn
     */
    protected function runBatch(string $name, string $lockKey, int $seconds, callable $fn): int
    {
        $r = app(BatchRunner::class)->run($name, $lockKey, $seconds, (bool) $this->option('dry-run'), $fn);
        foreach ($r['lines'] as $line) {
            $this->line($line);
        }

        return $r['status'] === 'error' ? self::FAILURE : self::SUCCESS;
    }
}
