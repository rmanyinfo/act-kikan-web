<?php

declare(strict_types=1);

namespace App\Repositories\Common;

/**
 * コード・施設・部屋マスタの読込（読むだけ）
 *
 * 2026-12-01 古屋さん依頼（共通部品①：コード・施設・部屋マスタの読込）
 */
class MasterRepository extends BaseRepository
{
    /**
     * コードマスタ（m_code）をコード種別ごとに読む。pass 列は読まない
     *
     * @return list<array<string, mixed>>
     */
    public function codes(string $cdsyu): array
    {
        return $this->select($this->sql('Common/m_code_ReadList'), ['cdsyu' => $cdsyu]);
    }

    /**
     * 施設マスタ（m_shisetu）を全件読む
     *
     * @return list<array<string, mixed>>
     */
    public function shisetu(): array
    {
        return $this->select($this->sql('Common/m_shisetu_ReadList'));
    }

    /**
     * 部屋マスタ（m_heya）を読み、使用日に合わせた部屋名（heyanm_siyoub）と時間帯区分（timkbn_siyoub）を付ける
     *
     * @param string $sisecd 施設コード（空なら全施設）
     * @param int    $ymd    使用日（yyyymmdd）
     * @return list<array<string, mixed>>
     */
    public function heya(string $sisecd, int $ymd): array
    {
        // PostgreSQL のプリペアドでは同じ名前のパラメータを2回使えないので、番号を付けて同じ値を渡す
        return $this->select($this->sql('Common/m_heya_ReadList_Siyoub'), [
            'ymd1' => $ymd, 'ymd2' => $ymd, 'ymd3' => $ymd,
            'ymd4' => $ymd, 'ymd5' => $ymd, 'ymd6' => $ymd,
            'sisecd1' => $sisecd, 'sisecd2' => $sisecd,
        ]);
    }
}
