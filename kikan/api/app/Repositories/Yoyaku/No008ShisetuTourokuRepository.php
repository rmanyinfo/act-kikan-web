<?php

declare(strict_types=1);

namespace App\Repositories\Yoyaku;

use App\Exceptions\DbException;
use App\Repositories\Common\BaseRepository;
use InvalidArgumentException;

/**
 * No.8 施設予約の登録（現行 TourokuShori・KyotuTouroku・SyosaiDispTouroku）の DB の読み書きのうち、
 * 予約詳細の更新（YoyakuSyosaiKoshinRepository）に無いもの。
 *
 * ・現行は文字をつないで SQL を作っていたものも、Web版はすべてバインドで渡す。
 * ・すべて呼ぶ側のトランザクション（tx）の中で使う。
 * 2026-12-03 古屋さん依頼「No.8 施設予約 区切り4（登録・新規作成）」
 */
class No008ShisetuTourokuRepository extends BaseRepository
{
    private const D = 'Yoyaku/No008/';

    /** 延長の印の列（UPDATE の列名に入れてよいもの） */
    private const ENCHO_COLS = ['men1', 'aen1', 'men2', 'aen2', 'men3', 'aen3'];

    /**
     * @template T
     * @param callable(): T $fn
     * @return T
     */
    public function tx(callable $fn): mixed
    {
        return $this->transaction(DbException::UPDATE, $fn);
    }

    /** 規制マスタにその施設・部屋の行があるか（現行 m_kisei_chk を LoadDataTable で読み、0＝行あり） */
    public function kiseiExists(string $sisecd, string $heyacd): bool
    {
        return $this->select($this->sql(self::D . 'kisei_Chk'), ['sisecd' => $sisecd, 'heyacd' => $heyacd]) !== [];
    }

    public function syosaiOto(int $yn, int $yr, int $ye, int $otoflg, int $today): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'syosai_OtoUpdate'),
            ['otoflg' => $otoflg, 'rewymd' => $today, 'ynendo' => $yn, 'yrenbn' => $yr, 'yoyeda' => $ye]);
    }

    /** @param array<string, int> $g 合計（kihonr・skijyr・…・zachosgk） */
    public function kyotuGokei(int $yn, int $yr, array $g): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'kyotu_GokeiUpdate'), $g + ['ynendo' => $yn, 'yrenbn' => $yr]);
    }

    public function kyotuTenken(int $yn, int $yr): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'kyotu_TenkenUpdate'), ['ynendo' => $yn, 'yrenbn' => $yr]);
    }

    public function kyotuStaEnd(int $yn, int $yr, int $sta, int $end): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'kyotu_StaEndUpdate'), ['staymd' => $sta, 'endymd' => $end, 'ynendo' => $yn, 'yrenbn' => $yr]);
    }

    public function kyotuNyukin(int $yn, int $yr, int $nyukin): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'kyotu_NyukinUpdate'), ['nyukin' => $nyukin, 'ynendo' => $yn, 'yrenbn' => $yr]);
    }

    /** 顧客の次の予約の使用開始日（無ければ null） */
    public function nextYoyaku(string $kokcd, int $today): ?int
    {
        $r = $this->selectOne($this->sql(self::D . 'kokyaku_NextYoyaku'), ['kokcd' => $kokcd, 'today' => $today]);

        return $r === null ? null : (int) $r['staymd'];
    }

    /** @return array<string, mixed>|null 顧客（あるかどうかだけ使う） */
    public function kokyaku(string $kokcd): ?array
    {
        return $this->selectOne($this->sql(self::D . 'kokyaku_Read'), ['kokcd' => $kokcd]);
    }

    public function kokyakuNexymd(string $kokcd, int $nexymd): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'kokyaku_NexymdUpdate'), ['nexymd' => $nexymd, 'kokcd' => $kokcd]);
    }

    public function kokyakuBiko(string $kokcd, string $biko): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'kokyaku_BikoUpdate'), ['biko' => $biko, 'kokcd' => $kokcd]);
    }

    public function idojyohounk(int $entymd, int $enttim, string $title, int $kakymd, string $seikyuno, int $sumi): void
    {
        $this->execute(DbException::INSERT, $this->sql(self::D . 'idojyohounk_Insert'),
            ['entymd' => $entymd, 'enttim' => $enttim, 'title' => $title, 'kakymd' => $kakymd, 'seikyuno' => $seikyuno, 'sumi' => $sumi]);
    }

    /** @return list<array<string, mixed>> 延長の印を移す元（m_eheya の部屋ごと） */
    public function eheyaJyokyo(int $taiymd, string $sisecd, string $eheyacd): array
    {
        return $this->select($this->sql(self::D . 'eheya_Jyokyo'), ['taiymd' => $taiymd, 'sisecd' => $sisecd, 'eheyacd' => $eheyacd]);
    }

    public function jyokyoEncho(int $taiymd, string $sisecd, string $heyacd, string $col): void
    {
        if (! in_array($col, self::ENCHO_COLS, true)) {
            throw new InvalidArgumentException("延長の列ではありません: {$col}");
        }
        $sql = str_replace('@COL', $col, $this->sql(self::D . 'jyokyo_EnchoSet'));
        $this->execute(DbException::UPDATE, $sql, ['taiymd' => $taiymd, 'sisecd' => $sisecd, 'heyacd' => $heyacd]);
    }
}
