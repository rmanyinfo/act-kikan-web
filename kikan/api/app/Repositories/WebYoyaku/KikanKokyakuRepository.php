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
    /**
     * 顧客だけ（現行 DC0003：担当者の表は見ず、m_kokyaku の renkj_1 を使っていた）
     * 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（直前割引予約・予約状況）」
     *
     * @return array<string, mixed>|null
     */
    public function find(string $kokcd): ?array
    {
        return $this->selectOne($this->sql('WebYoyaku/Waribiki/m_kokyaku_Read'), ['kokcd' => $kokcd]);
    }
}
