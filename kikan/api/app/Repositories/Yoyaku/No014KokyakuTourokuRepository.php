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

    // ── 2026-12-02 古屋さん依頼「No.14 顧客登録の残りを作る」：現行 ReadShori2・chkAzuzan・SetIhanData の読込

    /** @return list<array<string, mixed>> 予約履歴（予約番号の大きい順） */
    public function yoyakuRireki(string $kokcd): array
    {
        return $this->select($this->sql('Yoyaku/No014/yoyaku_Rireki'), ['kokcd' => $kokcd]);
    }

    /** @return list<array<string, mixed>> 料金履歴（請求番号の大きい順） */
    public function seikyuRireki(string $kokcd): array
    {
        return $this->select($this->sql('Yoyaku/No014/seikyu_Rireki'), ['kokcd' => $kokcd]);
    }

    /**
     * アラート（現行 lblAlert）：未納・一部・過納の請求があれば、その文言を「、」でつなぐ
     */
    public function alert(string $kokcd): string
    {
        $parts = [];
        foreach ([0 => '未納', 1 => '一部', 2 => '過納'] as $nyusta => $label) {
            if ($this->select($this->sql('Yoyaku/No014/seikyu_Check'), ['kokcd' => $kokcd, 'nyusta' => $nyusta]) !== []) {
                $parts[] = $label;
            }
        }

        return implode('、', $parts);
    }

    /** 預り金（現行 lblAzkin）：残りがあれば「返金予定」、なければ「なし」 */
    public function azukin(string $kokcd): string
    {
        return $this->select($this->sql('Yoyaku/No014/azukin_Check'), ['kokcd' => $kokcd]) !== [] ? '返金予定' : 'なし';
    }

    /** @return list<array<string, mixed>> 違反の一覧 */
    public function ihan(string $kokcd): array
    {
        return $this->select($this->sql('Yoyaku/No014/ihan_List'), ['kokcd' => $kokcd]);
    }
}
