<?php

declare(strict_types=1);

namespace App\Services\WebYoyaku\Batch;

/**
 * 連携バッチ（No.90〜93）のログ
 *
 * storage/logs/webyoyaku_batch-YYYYMMDD.log に「時刻 [バッチ名] 区分 内容」を 1 行ずつ書く。
 * 同じ行を画面（artisan の出力）にも出せるように、書いた行を返す。
 * 現行の exe は何も残さずに終わっていた（On Error GoTo）。何件見て何件入れたか・エラーを残すために作った。
 *
 * 2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」（README の「変える」6：エラーを残す）
 */
class BatchLog
{
    /** @var list<string> この回に書いた行（コマンドが画面に出す） */
    private array $lines = [];

    public function __construct(private readonly string $name)
    {
    }

    public function info(string $msg): void
    {
        $this->write('INFO', $msg);
    }

    public function warn(string $msg): void
    {
        $this->write('WARN', $msg);
    }

    public function error(string $msg): void
    {
        $this->write('ERROR', $msg);
    }

    /** @return list<string> */
    public function lines(): array
    {
        return $this->lines;
    }

    private function write(string $level, string $msg): void
    {
        $line = sprintf('%s [%s] %s %s', now()->format('Y/m/d H:i:s'), $this->name, $level, $msg);
        $this->lines[] = $line;
        @file_put_contents(
            storage_path('logs/webyoyaku_batch-' . now()->format('Ymd') . '.log'),
            $line . "\n",
            FILE_APPEND | LOCK_EX,
        );
    }
}
