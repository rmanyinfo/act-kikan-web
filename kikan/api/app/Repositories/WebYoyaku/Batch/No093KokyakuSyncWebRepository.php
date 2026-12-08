<?php

declare(strict_types=1);

namespace App\Repositories\WebYoyaku\Batch;

use App\Exceptions\DbException;
use App\Repositories\WebYoyaku\WebBaseRepository;

/**
 * No.93 顧客同期（現行 CusSyncProg）の Web予約 DB 側（web_kokyaku＝Web予約の会員）
 *
 * SQL は resources/sql/WebYoyaku/Batch/No093/。2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」
 */
class No093KokyakuSyncWebRepository extends WebBaseRepository
{
    private const D = 'WebYoyaku/Batch/No093/';

    public function tx(callable $fn): mixed
    {
        return $this->transaction(DbException::UPDATE, $fn);
    }

    /** @return list<array<string, mixed>> 会員を全部（パスワードは基幹の写しに入れるためだけに読む。画面・ログには出さない） */
    public function readAll(): array
    {
        return $this->select($this->sql(self::D . 'web_kokyaku_ReadAll'));
    }

    /** @param array<string, mixed> $k kokcd・kokkj・kokkn・mail1_1・daitel */
    public function insert(array $k): void
    {
        $this->execute(DbException::INSERT, $this->sql(self::D . 'web_kokyaku_Insert'), self::cols($k));
    }

    /** @param array<string, mixed> $k kokcd・kokkj・kokkn・mail1_1・daitel */
    public function update(array $k): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'web_kokyaku_Update'), self::cols($k));
    }

    public function delete(string $kokcd): void
    {
        $this->execute(DbException::DELETE, $this->sql(self::D . 'web_kokyaku_Delete'), ['kokcd' => $kokcd]);
    }

    /**
     * @param array<string, mixed> $k
     * @return array<string, mixed>
     */
    private static function cols(array $k): array
    {
        return ['kokcd' => $k['kokcd'], 'kokkj' => $k['kokkj'], 'kokkn' => $k['kokkn'], 'mail1_1' => $k['mail1_1'], 'daitel' => $k['daitel']];
    }
}
