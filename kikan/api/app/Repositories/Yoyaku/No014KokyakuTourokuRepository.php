<?php

declare(strict_types=1);

namespace App\Repositories\Yoyaku;

use App\Repositories\Common\BaseRepository;

/**
 * No.14 顧客登録（現行 Act.Yoyaku.KokyakuTouroku）の DB 読込（読むだけ。登録・更新はまだ作らない）
 * 2026-12-02 古屋さん依頼「顧客（登録・照会）を作る」
 */
class No014KokyakuTourokuRepository extends BaseRepository
{
    /** @return list<array<string, mixed>> */
    public function codeList(string $cdsyu): array
    {
        return $this->select($this->sql('Yoyaku/No014/code_List'), ['cdsyu' => $cdsyu]);
    }

    /** @return array<string, mixed>|null */
    public function kokyaku(string $kokcd): ?array
    {
        return $this->selectOne($this->sql('Yoyaku/No014/kokyaku_Read'), ['kokcd' => $kokcd]);
    }

    /** @return list<array<string, mixed>> */
    public function tanto(string $kokcd): array
    {
        return $this->select($this->sql('Yoyaku/No014/tanto_List'), ['kokcd' => $kokcd]);
    }
}
