<?php

declare(strict_types=1);

namespace App\Repositories\Common;

/**
 * 料金計算に使うマスタの読込（読むだけ）
 *
 * 2026-12-02 古屋さん依頼「料金計算の共通部分」（docs/解析/料金計算.md 5 章）
 */
class RyokinMasterRepository extends BaseRepository
{
    /** @var array<string, array<string, int>|null> */
    private array $hsCache = [];

    /** @var array<string, array<string, mixed>|null> */
    private array $heyaCache = [];

    /** @var array<string, int>|null|false */
    private array|null|false $ujCache = false;

    /** 部屋別使用料（無ければ null） @return array<string, int>|null */
    public function heyashiyoryo(string $sisecd, string $heyacd): ?array
    {
        $k = "{$sisecd}/{$heyacd}";
        if (! array_key_exists($k, $this->hsCache)) {
            $r = $this->selectOne($this->sql('Common/Ryokin/heyashiyoryo_Read'), ['sisecd' => $sisecd, 'heyacd' => $heyacd]);
            $this->hsCache[$k] = $r === null ? null : array_map(static fn ($v) => (int) $v, $r);
        }

        return $this->hsCache[$k];
    }

    /** 運用条件 recno 1（無ければ null） @return array<string, int>|null */
    public function unyojyoken(): ?array
    {
        if ($this->ujCache === false) {
            $r = $this->selectOne($this->sql('Common/Ryokin/unyojyoken_Read'));
            $this->ujCache = $r === null ? null : array_map(static fn ($v) => (int) $v, $r);
        }

        return $this->ujCache;
    }

    /** 部屋（無ければ null） @return array<string, mixed>|null */
    public function heya(string $sisecd, string $heyacd): ?array
    {
        $k = "{$sisecd}/{$heyacd}";
        if (! array_key_exists($k, $this->heyaCache)) {
            $this->heyaCache[$k] = $this->selectOne($this->sql('Common/Ryokin/heya_Read'), ['sisecd' => $sisecd, 'heyacd' => $heyacd]);
        }

        return $this->heyaCache[$k];
    }

    /** @var array<string, array<string, mixed>|null> */
    private array $calCache = [];

    /** カレンダ（施設・年月。無ければ null） @return array<string, mixed>|null */
    public function calendar(string $sisecd, int $taiym): ?array
    {
        $k = "{$sisecd}/{$taiym}";
        if (! array_key_exists($k, $this->calCache)) {
            $r = $this->selectOne($this->sql('Common/Ryokin/calendar_Read'), ['sisecd' => $sisecd, 'taiym' => $taiym]);
            $this->calCache[$k] = $r;
        }

        return $this->calCache[$k];
    }

    /**
     * 同じ予約の詳細（判定に使う列だけ）
     *
     * @return list<array<string, mixed>>
     */
    public function syosaiList(int $ynendo, int $yrenbn): array
    {
        return $this->select($this->sql('Common/Ryokin/syosai_List'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn]);
    }

    /**
     * 照合用の諸室の予約
     *
     * @return list<array<string, mixed>>
     */
    public function verifySyosituRows(int $from, int $to): array
    {
        return $this->select($this->sql('Common/Ryokin/verify_Syositu'), ['from' => $from, 'to' => $to]);
    }

    /**
     * 照合用の予約詳細
     *
     * @return list<array<string, mixed>>
     */
    public function verifyRows(int $from, int $to): array
    {
        return $this->select($this->sql('Common/Ryokin/verify_List'), ['from' => $from, 'to' => $to]);
    }
}
