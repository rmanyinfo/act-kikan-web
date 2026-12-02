<?php

declare(strict_types=1);

namespace App\Repositories\Master;

use App\Exceptions\DbException;
use App\Repositories\Common\BaseRepository;

/**
 * No.79 施設マスタ メンテナンス（現行 マスターメンテナンス/sstMst）の DB 読み書き
 * 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
 */
class No079ShisetuRepository extends BaseRepository
{
    /** @return list<array<string, mixed>> */
    public function list(): array
    {
        return $this->select($this->sql('Master/No079/shisetu_List'));
    }

    /** @return array<string, mixed>|null */
    public function read(string $sisecd): ?array
    {
        return $this->selectOne($this->sql('Master/No079/shisetu_Read'), ['sisecd' => $sisecd]);
    }

    /** @param array<string, mixed> $v sisecd, sisenm, post, addr1, tel, entymd, rewymd */
    public function insert(array $v): int
    {
        return $this->execute(DbException::INSERT, $this->sql('Master/No079/shisetu_Insert'), $v);
    }

    /** @param array<string, mixed> $v sisecd, sisenm, post, addr1, tel, entymd, rewymd */
    public function update(array $v): int
    {
        return $this->execute(DbException::UPDATE, $this->sql('Master/No079/shisetu_Update'), $v);
    }

    public function delete(string $sisecd): int
    {
        return $this->execute(DbException::DELETE, $this->sql('Master/No079/shisetu_Delete'), ['sisecd' => $sisecd]);
    }

    /** @param array<string, int|string> $v sisecd と休館情報24項目 */
    public function updateKyukan(array $v): int
    {
        return $this->execute(DbException::UPDATE, $this->sql('Master/No079/kyukan_Update'), $v);
    }
}