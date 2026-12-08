<?php

declare(strict_types=1);

namespace App\Services\WebYoyaku\Batch;

use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * 連携バッチ（No.90〜93）の共通の動かし方：重ねて動かさない・dry-run・書き込みの許可・ログ
 *
 * コマンド（app/Console/Commands/WebYoyaku/）から呼ぶ。No.21 直前割引予約管理の「現在数で更新」を
 * Web管理に作るときも、ここから No.91 を呼べば同じ決まりで動く。
 *
 * 決まり（docs/web予約/バッチ/README.md の「変える」5・6 と「安全のための決まり」）：
 *   ・同じロックの名前の前の回が終わっていなければ、今回は何もしないで終わる（Laravel のロック。cache の file）。
 *     落ちたときにロックが残り続けないよう、ロックには期限を付ける（$seconds 秒）。
 *   ・--dry-run のとき、または .env の WEBYOYAKU_ALLOW_WRITE が true でないときは、読むだけ（書く内容をログに出す）。
 *   ・書くときは、基幹 DB への書き込みもこの設定に従う（このプロセスだけ kikan.allow_write を true にする）。
 *     採番の部品（ShisetuShinkiService::saiban）が基幹の書き込みの許可を見るため。
 *   ・件数・エラーは BatchLog（storage/logs/webyoyaku_batch-YYYYMMDD.log）に書く。
 *
 * 2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」
 */
class BatchRunner
{
    /**
     * @param string                                  $name     ログに出す名前（例：No090）
     * @param string                                  $lockKey  ロックの名前（No.91 と 92 は同じ表を作るので同じ名前にする）
     * @param callable(BatchLog, bool): void          $fn       処理。2 つ目の引数は dry-run か
     * @return array{status:'ok'|'locked'|'error', dry:bool, lines:list<string>}
     */
    public function run(string $name, string $lockKey, int $seconds, bool $dryRequested, callable $fn): array
    {
        $log = new BatchLog($name);
        $dry = $dryRequested;
        if (! $dry && ! config('webyoyaku.allow_write')) {
            $dry = true;
            $log->info('WEBYOYAKU_ALLOW_WRITE が true でないため、書き込まずに --dry-run と同じ動きをします');
        }

        $lock = Cache::lock('webyoyaku-batch-' . $lockKey, $seconds);
        if (! $lock->get()) {
            $log->warn('前の回がまだ終わっていないため、何もしないで終わります（ロック：' . $lockKey . '）');

            return ['status' => 'locked', 'dry' => $dry, 'lines' => $log->lines()];
        }

        $before = config('kikan.allow_write');
        try {
            if (! $dry) {
                config(['kikan.allow_write' => true]);
            }
            $log->info($dry ? '開始（dry-run：読むだけ）' : '開始');
            $fn($log, $dry);
            $log->info('終了');

            return ['status' => 'ok', 'dry' => $dry, 'lines' => $log->lines()];
        } catch (Throwable $e) {
            // 中身（SQL の文など）はログにだけ書く。パスワードは例外の文に入らない
            $log->error('途中で止まりました：' . get_class($e) . '：' . $e->getMessage()
                . ($e->getPrevious() ? '（' . $e->getPrevious()->getMessage() . '）' : ''));

            return ['status' => 'error', 'dry' => $dry, 'lines' => $log->lines()];
        } finally {
            config(['kikan.allow_write' => $before]);
            $lock->release();
        }
    }
}
