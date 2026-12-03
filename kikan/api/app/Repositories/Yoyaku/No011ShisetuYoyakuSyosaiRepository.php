<?php

declare(strict_types=1);

namespace App\Repositories\Yoyaku;

use App\Repositories\Common\BaseRepository;

/**
 * No.11 予約詳細（現行 Act.Yoyaku.ShisetuYoyakuSyosai の FormShisetuYoyakuSyosai）の DB 読込
 *
 * 区切り2（表示）は読むだけ。予約共通・メモ・キャンセル待ちは No.8 のリポジトリを使う。
 * 現行は予約番号などを文字でつないで SQL に埋め込んでいたが、Web版はすべてバインドで渡す。
 * 2026-12-03 古屋さん依頼「施設予約（No.8）区切り2（予約詳細 No.11 の表示）」
 */
class No011ShisetuYoyakuSyosaiRepository extends BaseRepository
{
    private const D = 'Yoyaku/No011/';

    /** @return array<string, mixed>|null */
    public function syosai(int $ynendo, int $yrenbn, int $yoyeda): ?array
    {
        return $this->selectOne($this->sql(self::D . 'syosai_Read'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn, 'yoyeda' => $yoyeda]);
    }

    /** @return list<array<string, mixed>> */
    public function codes(string $cdsyu): array
    {
        return $this->select($this->sql(self::D . 'combo_Code'), ['cdsyu' => $cdsyu]);
    }

    /** @return list<array<string, mixed>> */
    public function shisetu(): array
    {
        return $this->select($this->sql(self::D . 'combo_Shisetu'));
    }

    /** @return array<string, mixed>|null 使用日に合わせた名前の部屋（貸出しする部屋だけ） */
    public function heyaComboChk(string $sisecd, string $heyacd, int $ymd): ?array
    {
        return $this->selectOne($this->sql(self::D . 'heya_ComboChk'), [
            'ymd1' => $ymd, 'ymd2' => $ymd, 'ymd3' => $ymd, 'sisecd' => $sisecd, 'heyacd' => $heyacd,
        ]);
    }

    public function syoshituUmu(string $sisecd, string $syucd): bool
    {
        return (int) ($this->selectOne($this->sql(self::D . 'heya_CheckSyoshitu'), ['sisecd' => $sisecd, 'syucd' => $syucd])['n'] ?? 0) > 0;
    }

    /** @return list<array<string, mixed>> */
    public function syosituList(int $ynendo, int $yrenbn, int $yoyeda): array
    {
        return $this->select($this->sql(self::D . 'syositu_List'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn, 'yoyeda' => $yoyeda]);
    }

    /** @return list<array<string, mixed>> */
    public function bihinList(int $ynendo, int $yrenbn, int $yoyeda): array
    {
        return $this->select($this->sql(self::D . 'bihin_List'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn, 'yoyeda' => $yoyeda]);
    }

    /** @return list<array<string, mixed>> */
    public function zatuList(int $ynendo, int $yrenbn, int $yoyeda): array
    {
        return $this->select($this->sql(self::D . 'zatu_List'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn, 'yoyeda' => $yoyeda]);
    }

    /** 駐車券（大分類 88・中分類 05）の料金の合計 */
    public function cyusyaKen(int $ynendo, int $yrenbn, int $yoyeda): int
    {
        return (int) ($this->selectOne($this->sql(self::D . 'bihin_CyusyaKenSum'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn, 'yoyeda' => $yoyeda])['gokei'] ?? 0);
    }

    /** @return array{n1:int,n2:int} 他部屋規制の件数（全部・音規制などを除いたもの） */
    public function kiseiCount(int $yoyano, int $yoyeda): array
    {
        $p = [];
        for ($i = 1; $i <= 6; $i++) {
            $p["y{$i}"] = $yoyano;
            $p["e{$i}"] = $yoyeda;
        }
        $r = $this->selectOne($this->sql(self::D . 'kisei_Count'), $p);

        return ['n1' => (int) ($r['n1'] ?? 0), 'n2' => (int) ($r['n2'] ?? 0)];
    }

    /** 前の規制の元として残っているか */
    public function jyokyoChk(int $yoyano, int $yoyeda): bool
    {
        $p = [];
        for ($i = 1; $i <= 3; $i++) {
            $p["y{$i}"] = $yoyano;
            $p["e{$i}"] = $yoyeda;
        }

        return $this->selectOne($this->sql(self::D . 'jyokyo_Chk'), $p) !== null;
    }

    /** 顧客の音注意（顧客が無ければ null） */
    public function kokyakuOto(string $kokcd): ?int
    {
        $r = $this->selectOne($this->sql(self::D . 'kokyaku_Oto'), ['kokcd' => $kokcd]);

        return $r === null ? null : (int) $r['otoflg'];
    }
}
