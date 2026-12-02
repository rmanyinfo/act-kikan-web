<?php

declare(strict_types=1);

namespace App\Repositories\Master;

use App\Exceptions\DbException;
use App\Repositories\Common\BaseRepository;

/**
 * No.85「音注意」規制設定（現行 マスターメンテナンス/Kisei）の DB 読み書き
 * 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
 */
class No085KiseiRepository extends BaseRepository
{
    /** @return list<array<string, mixed>> */
    public function list(): array
    {
        return $this->select($this->sql('Master/No085/kisei_List'));
    }

    /** @return list<array<string, mixed>> */
    public function heyaList(): array
    {
        return $this->select($this->sql('Master/No085/heya_List'));
    }

    /**
     * まとめて登録（同じ規制があるものは飛ばす）。登録した件数
     *
     * @param list<array<string, string>> $rows
     */
    public function insertAll(array $rows): int
    {
        return (int) $this->transaction(DbException::INSERT, function () use ($rows) {
            $n = 0;
            foreach ($rows as $r) {
                if ($this->selectOne($this->sql('Master/No085/kisei_Exists'), $r) !== null) {
                    continue;
                }
                $n += $this->execute(DbException::INSERT, $this->sql('Master/No085/kisei_Insert'), $r);
            }

            return $n;
        });
    }

    /** @param array<string, string> $v 新しい値と o_ で始まる元の値 */
    public function update(array $v): int
    {
        return $this->execute(DbException::UPDATE, $this->sql('Master/No085/kisei_Update'), $v);
    }

    /** @param array<string, string> $v */
    public function delete(array $v): int
    {
        return $this->execute(DbException::DELETE, $this->sql('Master/No085/kisei_Delete'), $v);
    }
}