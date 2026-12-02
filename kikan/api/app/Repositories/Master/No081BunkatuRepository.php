<?php

declare(strict_types=1);

namespace App\Repositories\Master;

use App\Exceptions\DbException;
use App\Repositories\Common\BaseRepository;

/**
 * No.81 分割部屋マスタ メンテナンス（現行 マスターメンテナンス/bnktHeyaMst）の DB 読み書き
 * 部屋の一覧は No080HeyaRepository::list、削除は No.80 と同じ SQL（Master/No080/bunkatu_Delete）を使う。
 * 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
 */
class No081BunkatuRepository extends BaseRepository
{
    /** @return array<string, mixed>|null */
    public function read(string $sisecd, string $heyacd): ?array
    {
        return $this->selectOne($this->sql('Master/No081/bunkatu_Read'), ['sisecd' => $sisecd, 'heyacd' => $heyacd]);
    }

    /** @param array<string, int|string> $v */
    public function insert(array $v): int
    {
        return $this->execute(DbException::INSERT, $this->sql('Master/No081/bunkatu_Insert'), $v);
    }

    /** @param array<string, int|string> $v */
    public function update(array $v): int
    {
        return $this->execute(DbException::UPDATE, $this->sql('Master/No081/bunkatu_Update'), $v);
    }

    public function delete(string $sisecd, string $heyacd): int
    {
        return $this->execute(DbException::DELETE, $this->sql('Master/No080/bunkatu_Delete'), ['sisecd' => $sisecd, 'heyacd' => $heyacd]);
    }
}