<?php

declare(strict_types=1);

namespace App\Repositories\Yoyaku;

use App\Repositories\Common\BaseRepository;

/**
 * No.8 施設予約・No.11 予約詳細の帳票で読むデータ（resources/sql/Yoyaku/Print/）
 *
 * 2026-12-03 古屋さん依頼「No.8・No.11 区切り6（帳票）」
 */
class YoyakuPrintRepository extends BaseRepository
{
    private const D = 'Yoyaku/Print/';

    /** @return list<array<string, mixed>> 鍵使用書のデータ（現行 Read_YoyakuSyosai。取消・キャンセル・マスタ段階は出ない） */
    public function uchiawase(int $yn, int $yr, int $ye): array
    {
        return $this->select($this->sql(self::D . 'uchiawase_Syosai'), ['yn' => $yn, 'yr' => $yr, 'ye' => $ye]);
    }

    /** @return list<array<string, mixed>> 請求（Z か S）の入金状態ごとの合計（現行 Read_seikyuchkZ・Read_seikyuchkS） */
    public function seikyuChk(string $seisyu, int $yn, int $yr): array
    {
        return $this->select($this->sql(self::D . 'seikyu_Chk'), ['seisyu' => $seisyu, 'snendo' => $yn, 'srenbn' => $yr]);
    }

    /** 分割の請求（Z か S）があるか（現行 Read_seikyuchkBun・Read_seikyuchkSBun） */
    public function seikyuBun(string $seisyu, int $yn, int $yr): bool
    {
        return $this->select($this->sql(self::D . 'seikyu_Bun'), ['seisyu' => $seisyu, 'snendo' => $yn, 'srenbn' => $yr]) !== [];
    }

    /** @return list<array<string, mixed>> 備品ご利用明細書のデータ（現行 Read_BihinMeisai） */
    public function bihin(int $yn, int $yr, int $ye): array
    {
        return $this->select($this->sql(self::D . 'bihin_Meisai'), ['yn' => $yn, 'yr' => $yr, 'ye' => $ye]);
    }

    /**
     * 予約詳細枝番情報一覧の「他規制」（現行 f_yoyakujyokyo_ReadKiseiDisp。並びは他規制CD）
     *
     * @return list<array<string, mixed>>
     */
    public function kiseiDisp(int $yoyano, int $yoyeda, int $symd, int $eymd): array
    {
        $p = [];
        for ($i = 1; $i <= 24; $i++) {
            $p["y{$i}"] = $yoyano;
            $p["e{$i}"] = $yoyeda;
        }
        for ($i = 1; $i <= 6; $i++) {
            $p["s{$i}"] = $symd;
            $p["t{$i}"] = $eymd;
        }

        return $this->select($this->sql(self::D . 'ichiran_KiseiDisp'), $p);
    }
}
