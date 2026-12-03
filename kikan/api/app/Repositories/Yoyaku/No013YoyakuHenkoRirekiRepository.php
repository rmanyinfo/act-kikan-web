<?php

declare(strict_types=1);

namespace App\Repositories\Yoyaku;

use App\Repositories\Common\BaseRepository;

/**
 * No.13 予約変更履歴（現行 Act.Yoyaku.YoyakuhenkouRireki）の DB 読込（読むだけ）
 *
 * 2026-12-03 古屋さん依頼「予約の残り No.13 予約変更履歴」
 */
class No013YoyakuHenkoRirekiRepository extends BaseRepository
{
    /**
     * 履歴（現行 ReadShori。枝番の範囲は「指定する」に印があるときだけ。空の欄は条件なし）
     *
     * @return list<array<string, mixed>>
     */
    public function read(int $yn, int $yr, ?int $edaS, ?int $edaE): array
    {
        return $this->select($this->sql('Yoyaku/No013/rireki_Read'), [
            'yn' => $yn, 'yr' => $yr, 'edas' => $edaS, 'edas2' => $edaS, 'edae' => $edaE, 'edae2' => $edaE,
        ]);
    }
}
