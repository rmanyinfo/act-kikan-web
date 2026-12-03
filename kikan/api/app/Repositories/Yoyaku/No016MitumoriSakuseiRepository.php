<?php

declare(strict_types=1);

namespace App\Repositories\Yoyaku;

use App\Repositories\Common\BaseRepository;

/**
 * No.16 見積のみ登録（現行 Act.Yoyaku.MitumoriSakusei の FormMitumoriSakusei）の DB 読込のうち、No.8 と違うもの
 *   ほかの読込は No.8 の No008ShisetuYoyakuRepository を使う。
 * 2026-12-03 古屋さん依頼「見積：No.8「見積作成」・No.16 見積のみ登録（予約の残り）」
 */
class No016MitumoriSakuseiRepository extends BaseRepository
{
    private const D = 'Yoyaku/No016/';

    /** @return list<array<string, mixed>> */
    public function syosaiList(int $ynendo, int $yrenbn): array
    {
        return $this->select($this->sql(self::D . 'syosai_List'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn]);
    }

    /** @return list<array<string, mixed>> */
    public function tantoList(string $kokcd): array
    {
        return $this->select($this->sql(self::D . 'tanto_List'), ['kokcd' => $kokcd]);
    }

    /** @return list<array<string, mixed>> */
    public function mitumoriList(int $ynendo, int $yrenbn): array
    {
        return $this->select($this->sql(self::D . 'mitumori_List'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn]);
    }
}
