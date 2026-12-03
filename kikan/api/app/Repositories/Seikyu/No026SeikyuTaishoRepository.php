<?php

declare(strict_types=1);

namespace App\Repositories\Seikyu;

use App\Repositories\Common\BaseRepository;

/**
 * No.26 請求対象検索（現行 Act.Seikyu.SeikyuTaisho の FormSeikyuTaisho）の DB の読み
 *
 * SQL は resources/sql/Seikyu/No026/（現行の SQL の文のまま。基準日・担当者はバインド）。
 * 2026-12-04 古屋さん依頼「お金：No.25・26 検索」
 */
class No026SeikyuTaishoRepository extends BaseRepository
{
    private const D = 'Seikyu/No026/';

    /** @return list<array<string, mixed>> */
    public function codeList(string $cdsyu): array
    {
        return $this->select($this->sql(self::D . 'code_List'), ['cdsyu' => $cdsyu]);
    }

    /**
     * 現行 btnSearch_Click の SQL（市負担／ゼロ円精算／ふだん＝3割・7割・全額1・全額2・精算 を UNION ALL）
     *   tanto：担当者コード（数。null は条件なし。現行 "k.tantcd1 = " & CInt(Val(値)) を各 SELECT の後ろに AND で足す）
     *
     * @return list<array<string, mixed>>
     */
    public function search(int $kijyun, ?int $tanto, bool $sftn, bool $zero): array
    {
        $names = $sftn ? ['sftnSql'] : ($zero ? ['ZeroSeisanSql'] : ['wari3Sql', 'wari7Sql', 'zengaku1Sql', 'zengaku2Sql', 'seisanSql']);
        $parts = [];
        $p = [];
        foreach ($names as $i => $n) {
            $sql = $this->sql(self::D . $n);
            // 名前つきの値は 1 回しか使えないので、SELECT ごとに名前を変える
            foreach (['k1', 'k2'] as $k) {
                if (str_contains($sql, ':' . $k)) {
                    $sql = str_replace(':' . $k, ":{$k}_{$i}", $sql);
                    $p["{$k}_{$i}"] = $kijyun;
                }
            }
            if ($tanto !== null) {
                $sql .= " AND k.tantcd1 = :tanto_{$i}";
                $p["tanto_{$i}"] = $tanto;
            }
            $parts[] = $sql;
        }

        // 現行と同じく並びは決めない（UNION ALL のつなぎの順）
        return $this->select(implode("\n UNION ALL \n", $parts), $p);
    }

    /**
     * 予約ごとの請求（請求枝番の順）
     *
     * @param list<int> $keys 年度×100000＋連番
     * @return list<array<string, mixed>>
     */
    public function seikyuByYoyaku(array $keys): array
    {
        return $keys === [] ? [] : $this->select($this->sql(self::D . 'seikyu_ByYoyaku'), ['keys' => '{' . implode(',', $keys) . '}']);
    }

    /**
     * @param list<int> $keys 年度×100000＋連番
     * @return list<array<string, mixed>>
     */
    public function kyotuByYoyaku(array $keys): array
    {
        return $keys === [] ? [] : $this->select($this->sql(self::D . 'kyotu_ByYoyaku'), ['keys' => '{' . implode(',', $keys) . '}']);
    }
}
