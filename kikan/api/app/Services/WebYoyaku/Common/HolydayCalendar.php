<?php

declare(strict_types=1);

namespace App\Services\WebYoyaku\Common;

/**
 * 祝日・休館日（現行 cmnFunc.php の getHolyDayArray／getClosingDayArray）
 *
 * 現行は holyday/holyday.csv・closingday.csv の 1 列目（YYYYMMDD）を読んでいた。同じファイルを
 * config('webyoyaku.holyday_dir')（既定 resources/webyoyaku/holyday）から読む。
 * 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（空き室・検索）」
 */
class HolydayCalendar
{
    /** @var array<string, list<string>> */
    private array $cache = [];

    /** @return list<string> 祝日（YYYYMMDD） */
    public function holydays(): array
    {
        return $this->read('holyday.csv');
    }

    /** @return list<string> 休館日（YYYYMMDD） */
    public function closingDays(): array
    {
        return $this->read('closingday.csv');
    }

    /** @return list<string> */
    private function read(string $file): array
    {
        if (isset($this->cache[$file])) {
            return $this->cache[$file];
        }
        $dir = config('webyoyaku.holyday_dir') ?: resource_path('webyoyaku/holyday');
        $list = [];
        $fp = @fopen(rtrim((string) $dir, '/' . DIRECTORY_SEPARATOR) . '/' . $file, 'r');
        if ($fp !== false) {
            while (($data = fgetcsv($fp, 0, ',', '"', '')) !== false) {
                $v = trim((string) ($data[0] ?? ''));
                if ($v !== '') {
                    $list[] = $v;
                }
            }
            fclose($fp);
        }

        return $this->cache[$file] = $list;
    }
}
