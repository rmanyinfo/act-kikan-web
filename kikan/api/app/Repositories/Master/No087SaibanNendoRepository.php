<?php

declare(strict_types=1);

namespace App\Repositories\Master;

use App\Exceptions\DbException;
use App\Repositories\Common\BaseRepository;

/**
 * No.87 システム採番年度更新（現行 マスターメンテナンス/saibanNendoKoushin）の DB 読み書き
 * 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
 */
class No087SaibanNendoRepository extends BaseRepository
{
    /** @return list<array<string, mixed>> */
    public function list(): array
    {
        return $this->select($this->sql('Master/No087/saiban_List'));
    }

    public function update(int $siyouy, int $newno): int
    {
        return $this->execute(DbException::UPDATE, $this->sql('Master/No087/saiban_Update'), ['siyouy' => $siyouy, 'newno' => $newno]);
    }
}