<?php

declare(strict_types=1);

namespace App\Repositories\Master;

use App\Exceptions\DbException;
use App\Repositories\Common\BaseRepository;

/**
 * No.76 運用条件マスタ メンテナンス（現行 マスターメンテナンス/unyoJknMst）の DB 読み書き
 * 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
 */
class No076UnyoRepository extends BaseRepository
{
    /** 更新で書く列（現行の fieldSet の順） */
    public const WRITE_COLUMNS = ['sichkj', 'sichkn', 'zaikj', 'zaikn', 'rijikj', 'rijikn', 'renkj', 'renkn', 'zapost', 'zaaddr', 'zaitel', 'zaifax', 'kinnm1', 'sitenm1', 'kouzsy1', 'kouzno1', 'kouzkj1', 'kouzkn1', 'kinnm2', 'sitenm2', 'kouzsy2', 'kouzno2', 'kouzkj2', 'kouzkn2', 'saiji1', 'stanen1', 'statuk1', 'saiji2', 'stanen2', 'statuk2', 'saiji3', 'stanen3', 'statuk3', 'saiji4', 'stanen4', 'statuk4', 'saiji5', 'stanen5', 'statuk5', 'saiji6', 'stanen6', 'statuk6', 'keicd1', 'asta1', 'aend1', 'psta1', 'pend1', 'nsta1', 'nend1', 'keicd2', 'asta2', 'aend2', 'psta2', 'pend2', 'nsta2', 'nend2', 'keicd3', 'asta3', 'aend3', 'psta3', 'pend3', 'nsta3', 'nend3', 'hukugo1', 'hukugo2', 'syhzei', 'zei1', 'tekib1', 'zei2', 'tekib2', 'zei3', 'tekib3', 'zei4', 'tekib4', 'biko', 'entymd', 'syorib', 'rewymd'];

    /** @return array<string, mixed>|null */
    public function read(): ?array
    {
        return $this->selectOne($this->sql('Master/No076/unyo_Read'));
    }

    /** @param array<string, int|float|string> $v */
    public function update(array $v): int
    {
        return $this->execute(DbException::UPDATE, $this->sql('Master/No076/unyo_Update'), $v);
    }
}