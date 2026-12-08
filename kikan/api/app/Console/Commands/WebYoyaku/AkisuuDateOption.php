<?php

declare(strict_types=1);

namespace App\Console\Commands\WebYoyaku;

use Carbon\CarbonImmutable;

/**
 * No.91・92 の --date（「今日」を変える。確かめる用）を読む
 *
 * 2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」（README の主な引数）
 */
trait AkisuuDateOption
{
    /** 「今日」。--date が日付の形でなければ null（エラーを出す） */
    private function today(): ?CarbonImmutable
    {
        $opt = (string) $this->option('date');
        if ($opt === '') {
            return CarbonImmutable::today();
        }
        $d = CarbonImmutable::createFromFormat('!Ymd', $opt);
        if ($d === false || $d->format('Ymd') !== $opt) {
            $this->error('--date は YYYYMMDD の形で指定してください（例：20261209）');

            return null;
        }

        return $d;
    }
}
