<?php

declare(strict_types=1);

namespace App\Repositories\Yoyaku;

use App\Exceptions\DbException;
use App\Repositories\Common\BaseRepository;

/**
 * No.37 サポートサービス発注（現行 基幹システム/Act.SS.HacchuStart の FormSSHacchu）の DB の読み書き
 *
 * SQL は resources/sql/Yoyaku/No037/。見積の採番・見積の行を書くところは、No.8・No.16 の見積作成と同じ
 * MitumoriSakuseiRepository を使う（呼ぶ側で 1 つのトランザクションにまとめる）。値はすべてバインド。
 * 2026-12-04 古屋さん依頼「サポート：No.37 サポートサービス発注」
 */
class No037SsHacchuRepository extends BaseRepository
{
    private const D = 'Yoyaku/No037/';

    public function tx(string $kind, callable $fn): mixed
    {
        return $this->transaction($kind, $fn);
    }

    /** @return array<string, mixed>|null */
    public function kyotu(int $ynendo, int $yrenbn): ?array
    {
        return $this->selectOne($this->sql(self::D . 'kyotu_Read'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn]);
    }

    /** @return list<array<string, mixed>> */
    public function supports(int $ynendo, int $yrenbn): array
    {
        return $this->select($this->sql(self::D . 'supports_Read'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn]);
    }

    public function serviceName(string $cd): ?string
    {
        $r = $this->selectOne($this->sql(self::D . 'code_Read'), ['cd' => $cd]);

        return $r === null ? null : (string) ($r['nihong'] ?? '');
    }

    /** @return list<array<string, mixed>> */
    public function tkigyoList(): array
    {
        return $this->select($this->sql(self::D . 'tkigyo_List'));
    }

    public function shisetuName(string $sisecd): string
    {
        return (string) ($this->selectOne($this->sql(self::D . 'shisetu_Name'), ['sisecd' => $sisecd])['sisenm'] ?? '');
    }

    public function heyaName(string $sisecd, string $heyacd): string
    {
        return (string) ($this->selectOne($this->sql(self::D . 'heya_Name'), ['sisecd' => $sisecd, 'heyacd' => $heyacd])['heyanm'] ?? '');
    }

    /** @return list<array<string, mixed>> */
    public function tantoList(): array
    {
        return $this->select($this->sql(self::D . 'tanto_List'));
    }

    /** @return list<array<string, mixed>> */
    public function bihinFax(): array
    {
        return $this->select($this->sql(self::D . 'bihin_Fax'));
    }

    /** 発注書（$sai=true は発注済の出し直しで、発注日を変えない） */
    public function hacyu(int $yn, int $yr, int $suppno, int $hacyuno, int $today, bool $sai): void
    {
        $p = ['ynendo' => $yn, 'yrenbn' => $yr, 'suppno' => $suppno, 'hacyuno' => $hacyuno, 'rewymd' => $today];
        $this->execute(DbException::UPDATE, $this->sql(self::D . ($sai ? 'supports_HacyuSai' : 'supports_Hacyu')), $sai ? $p : $p + ['hacymd' => $today]);
    }

    /** 確認書（kakunin）・変更確認書（henko） */
    public function kakunin(string $kind, int $yn, int $yr, int $suppno, int $today): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . ($kind === 'henko' ? 'supports_Henko' : 'supports_Kakunin')),
            ['ynendo' => $yn, 'yrenbn' => $yr, 'suppno' => $suppno, 'ymd' => $today, 'rewymd' => $today]);
    }

    public function clear(int $yn, int $yr, int $suppno, int $today): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'supports_Clear'), ['ynendo' => $yn, 'yrenbn' => $yr, 'suppno' => $suppno, 'rewymd' => $today]);
    }
}
