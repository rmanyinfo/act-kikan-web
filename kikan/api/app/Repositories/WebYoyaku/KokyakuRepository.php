<?php

declare(strict_types=1);

namespace App\Repositories\WebYoyaku;

use App\Exceptions\DbException;

/**
 * Web予約の利用者（web_kokyaku）と管理（tbl_manage）
 *
 * 現行は checkFormdata で web_kokyaku を全件読んで kokcd で引いていた。ここでは 1 件だけ読む（結果は同じ）。
 * 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（ログイン・パスワード）」
 */
class KokyakuRepository extends WebBaseRepository
{
    /** @return array<string, mixed>|null */
    public function find(string $kokcd): ?array
    {
        return $this->selectOne($this->sql('WebYoyaku/Common/web_kokyaku_Read'), ['kokcd' => $kokcd]);
    }

    public function updatePass(string $kokcd, string $encrypted): int
    {
        return $this->execute(DbException::UPDATE, $this->sql('WebYoyaku/Common/web_kokyaku_UpdatePass'), [
            'kokcd' => $kokcd,
            'pass'  => $encrypted,
        ]);
    }

    /** 現行 LI0001：ログインの受付を休止しているか */
    public function isLockLogin(): bool
    {
        return $this->select($this->sql('WebYoyaku/Common/tbl_manage_ReadLock')) !== [];
    }

    /** 現行 LI0001：休止時の案内の URL（tbl_manage の 1 行目の guidelink） */
    public function guideLink(): string
    {
        $row = $this->selectOne($this->sql('WebYoyaku/Common/tbl_manage_Read'));

        return trim((string) ($row['guidelink'] ?? ''));
    }
}
