<?php

declare(strict_types=1);

namespace App\Repositories\WebYoyaku\Batch;

use App\Repositories\Common\BaseRepository;

/**
 * No.91・92（空き状況）の基幹 DB 側：直前割引の部屋の空いている数を数える（読むだけ）
 *
 * 2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」
 */
class No091_092AkisuuKikanRepository extends BaseRepository
{
    /**
     * @return array<int, array{0:int,1:int,2:int}> 日 → 午前・午後・夜の空いている部屋の数（行の無い日は入らない）
     */
    public function akiCnt(int $from, int $to): array
    {
        $out = [];
        foreach ($this->select($this->sql('WebYoyaku/Batch/No091_092/f_yoyakujyokyo_ReadAkiCnt'), ['from' => $from, 'to' => $to]) as $r) {
            $out[(int) $r['taiymd']] = [(int) $r['acnt'], (int) $r['pcnt'], (int) $r['ncnt']];
        }

        return $out;
    }
}
