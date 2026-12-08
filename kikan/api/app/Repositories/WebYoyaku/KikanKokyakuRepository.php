<?php

declare(strict_types=1);

namespace App\Repositories\WebYoyaku;

use App\Repositories\Common\BaseRepository;

/**
 * Web予約から読む基幹の顧客（m_kokyaku）と担当者（f_tanto の 1 人目）。基幹 DB を読むだけ。
 * 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（研修交流センター申込）」
 */
class KikanKokyakuRepository extends BaseRepository
{
    /** @return array<string, mixed>|null */
    public function findWithTanto(string $kokcd): ?array
    {
        return $this->selectOne($this->sql('WebYoyaku/Moushikomi/m_kokyaku_ReadTanto'), ['kokcd' => $kokcd]);
    }
}
