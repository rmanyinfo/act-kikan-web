<?php

declare(strict_types=1);

namespace App\Repositories\Master;

use App\Exceptions\DbException;
use App\Repositories\Common\BaseRepository;

/**
 * No.86 編集中メンテナンス（現行 マスターメンテナンス/dispchk）の DB 読み書き
 * 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
 */
class No086DispchkRepository extends BaseRepository
{
    /** @return list<array<string, mixed>> */
    public function list(): array
    {
        return $this->select($this->sql('Master/No086/dispchk_List'));
    }

    /** 1件の編集中を消す（消えた件数） */
    public function delete(int $yoybn): int
    {
        return $this->execute(DbException::DELETE, $this->sql('Master/No086/dispchk_Delete'), ['yoybn' => $yoybn]);
    }
}