<?php

declare(strict_types=1);

namespace App\Repositories\WebYoyaku;

use App\Repositories\Common\BaseRepository;

/**
 * Web予約から読む基幹の予約状況（f_yoyakujyokyo）。
 * 基幹 DB（既定の接続）を読むだけ。書き込みの関数は置かない。
 * 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（空き室・検索）」
 */
class YoyakuJyokyoRepository extends BaseRepository
{
    /**
     * @param list<string> $cds 「施設CD-部屋CD」（続き部屋はばらしたもの）
     * @return list<array<string, mixed>>
     */
    public function range(int $fromYmd, int $toYmd, array $cds): array
    {
        if ($cds === []) {
            return [];
        }

        return $this->select($this->sql('WebYoyaku/Kensaku/f_yoyakujyokyo_ReadRange'), [
            'from_ymd' => $fromYmd,
            'to_ymd'   => $toYmd,
            'cds'      => implode(',', $cds),
        ]);
    }

    /**
     * その月の全部の部屋（現行 RV0003・RV0004 の taiymd > 年月00 and taiymd <= 年月31）
     * 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（研修交流センター申込）」
     *
     * @return list<array<string, mixed>>
     */
    public function month(string $sysYear, string $sysMon): array
    {
        return $this->select($this->sql('WebYoyaku/Moushikomi/f_yoyakujyokyo_ReadMonth'), [
            'from_ymd' => (int) ($sysYear . $sysMon . '00'),
            'to_ymd'   => (int) ($sysYear . $sysMon . '31'),
        ]);
    }

    /** @return list<array<string, mixed>> */
    public function day(int $ymd): array
    {
        return $this->select($this->sql('WebYoyaku/Kensaku/f_yoyakujyokyo_ReadDay'), ['taiymd' => $ymd]);
    }
}
