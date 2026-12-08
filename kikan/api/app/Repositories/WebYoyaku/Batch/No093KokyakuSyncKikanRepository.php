<?php

declare(strict_types=1);

namespace App\Repositories\WebYoyaku\Batch;

use App\Exceptions\DbException;
use App\Repositories\Common\BaseRepository;

/**
 * No.93 顧客同期（現行 CusSyncProg）の基幹 DB 側（m_kokyaku・f_tanto を読む、web_kokyaku＝Web予約の会員の写しを作り直す）
 *
 * SQL は resources/sql/WebYoyaku/Batch/No093/。2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」
 */
class No093KokyakuSyncKikanRepository extends BaseRepository
{
    private const D = 'WebYoyaku/Batch/No093/';

    public function tx(callable $fn): mixed
    {
        return $this->transaction(DbException::UPDATE, $fn);
    }

    /** @return list<array<string, mixed>> 削除していない顧客と担当者 1 番のメール・電話 */
    public function kokyaku(): array
    {
        return $this->select($this->sql(self::D . 'm_kokyaku_ReadSync'));
    }

    /** 写しを全部消す */
    public function deleteCopy(): int
    {
        return $this->execute(DbException::DELETE, $this->sql(self::D . 'web_kokyaku_DeleteCopy'));
    }

    /** @param array<string, mixed> $k web_kokyaku の 1 行（パスワードも写す＝現行のまま） */
    public function insertCopy(array $k): void
    {
        $this->execute(DbException::INSERT, $this->sql(self::D . 'web_kokyaku_InsertCopy'), [
            'kokcd' => $k['kokcd'], 'kokkj' => $k['kokkj'], 'kokkn' => $k['kokkn'],
            'mail1_1' => $k['mail1_1'], 'daitel' => $k['daitel'], 'pass' => $k['pass'],
        ]);
    }
}
