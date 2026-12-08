<?php

declare(strict_types=1);

namespace App\Repositories\WebYoyaku;

/**
 * 空き室・検索の画面が読む Web予約 DB の表（web_akisuu・tbl_inst）。読むだけ。
 * 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（空き室・検索）」
 */
class KensakuRepository extends WebBaseRepository
{
    /** @return list<array<string, mixed>> */
    public function akisuuList(): array
    {
        return $this->select($this->sql('WebYoyaku/Kensaku/web_akisuu_ReadList'));
    }

    /** @return list<array<string, mixed>> */
    public function instList(): array
    {
        return $this->select($this->sql('WebYoyaku/Kensaku/tbl_inst_ReadList'));
    }
}
