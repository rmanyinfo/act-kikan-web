<?php

declare(strict_types=1);

namespace App\Repositories\Yoyaku;

use App\Exceptions\DbException;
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

    // ---------------------------------------------------------------- 他部屋規制（現行 FormTaheyaKisei）2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）他部屋規制」

    /** @return list<array<string, mixed>> 他部屋規制の一覧（現行 f_yoyakujyokyo_ReadKiseiList） */
    public function taheyaList(int $yoyano, int $yoyeda): array
    {
        $p = [];
        for ($i = 1; $i <= 6; $i++) {
            $p["y{$i}"] = $yoyano;
            $p["e{$i}"] = $yoyeda;
        }

        return $this->select($this->sql(self::D . 'taheya_KiseiList'), $p);
    }

    /** @return list<array<string, mixed>> 貸出しする部屋（全部の施設。施設・部屋の順） */
    public function taheyaHeya(): array
    {
        return $this->select($this->sql(self::D . 'taheya_HeyaList'));
    }

    /** 音規制のうち、備考が「音規制（マスタ自動）」でないものの件数（現行 f_yoyakujyokyo_ReadKiseiList3） */
    public function taheyaOtoCount(int $yoyano, int $yoyeda): int
    {
        $p = [];
        for ($i = 1; $i <= 3; $i++) {
            $p["y{$i}"] = $yoyano;
            $p["e{$i}"] = $yoyeda;
        }

        return (int) ($this->selectOne($this->sql(self::D . 'taheya_OtoCount'), $p)['n'] ?? 0);
    }

    /**
     * 予約詳細のキャン中の印を 1 つの時間帯だけ書く（現行 chkCanA_UPDATE ほか）。$n は 1〜3（A・P・N）
     * 2026-12-04 古屋さん依頼「今の遷移、注意とかのポップアップとかも調査して完全に移植するようにして」
     */
    public function syosaiCanOne(int $ynendo, int $yrenbn, int $yoyeda, int $n, bool $on): void
    {
        $sql = str_replace('{N}', (string) max(1, min(3, $n)), $this->sql(self::D . 'syosai_CanOne'));
        $this->execute(DbException::UPDATE, $sql, ['v' => $on ? 1 : 0, 'ynendo' => $ynendo, 'yrenbn' => $yrenbn, 'yoyeda' => $yoyeda]);
    }

    /** 予約詳細の音注意を書く（現行 OTOKiseiAUTO の終わり：UPDATE f_yoyakusyosai SET otoflg = 1／0） */
    public function otoSet(int $ynendo, int $yrenbn, int $yoyeda, bool $on): void
    {
        $this->execute(DbException::UPDATE, 'UPDATE f_yoyakusyosai SET otoflg = :v WHERE ynendo = :ynendo AND yrenbn = :yrenbn AND yoyeda = :yoyeda',
            ['v' => $on ? 1 : 0, 'ynendo' => $ynendo, 'yrenbn' => $yrenbn, 'yoyeda' => $yoyeda]);
    }
    /** 予約詳細の音注意をはずす（現行 OTO_UPDATE） */
    public function otoOff(int $ynendo, int $yrenbn, int $yoyeda): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'syosai_OtoOff'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn, 'yoyeda' => $yoyeda]);
    }
}
