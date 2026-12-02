<?php

declare(strict_types=1);

namespace App\Repositories\Common;

/**
 * 請求明細の組み立て（SeikyuMeisaiBuilder）に渡す読み込み。マスタは1回の処理の中で覚えておく。
 * 2026-12-02 古屋さん依頼「No.23 請求情報 区切り2b（請求書作成）」
 */
class SeikyuMeisaiSourceRepository extends BaseRepository
{
    private const D = 'Common/Seikyu/';

    /** @var array<string, mixed> */
    private array $cache = [];

    /** @return array<string, callable> SeikyuMeisaiBuilder の $src */
    public function sources(): array
    {
        return [
            'heya' => fn (string $s, string $h) => $this->memo("heya|$s|$h", fn () => $this->selectOne($this->sql(self::D . 'meisai_Heya'), ['sisecd' => $s, 'heyacd' => $h])),
            'heyashiyoryo' => fn (string $s, string $h) => $this->memo("hs|$s|$h", fn () => $this->selectOne($this->sql(self::D . 'meisai_Heyashiyoryo'), ['sisecd' => $s, 'heyacd' => $h])),
            'bihin' => fn (int $y, int $r, int $e, int $type) => $this->select($this->sql(self::D . ($type === 1 ? 'meisai_BihinList' : 'meisai_ZatuList')), ['ynendo' => $y, 'yrenbn' => $r, 'yoyeda' => $e]),
            'syositu' => fn (int $y, int $r, int $e) => $this->select($this->sql(self::D . 'meisai_SyosituList'), ['ynendo' => $y, 'yrenbn' => $r, 'yoyeda' => $e]),
            'supports' => fn (int $y, int $r) => $this->select($this->sql(self::D . 'meisai_Supports'), ['ynendo' => $y, 'yrenbn' => $r]),
            'bihsybName' => fn (string $cd) => $this->memo("bihsyb|$cd", function () use ($cd) {
                $r = $this->selectOne($this->sql(self::D . 'meisai_Bihsyb'), ['cd' => $cd]);

                return $r === null ? null : (string) ($r['nihong'] ?? '');
            }),
            'bihinkyotu' => fn (int $syosyb, string $dai, string $chu, string $syo, int $kika, string $hs, string $hh) => $this->memo("bk|$syosyb|$dai|$chu|$syo|$kika|$hs|$hh",
                fn () => $this->selectOne($this->sql(self::D . 'meisai_Bihinkyotu'), ['syosyb' => $syosyb, 'daibun' => $dai, 'chubun' => $chu, 'syobun' => $syo, 'kikacd' => $kika, 'hsiscd' => $hs, 'hheycd' => $hh])),
            'bihfki3' => fn (string $dai, string $chu, string $syo) => $this->memo("bf3|$dai|$chu|$syo", function () use ($dai, $chu, $syo) {
                $rows = $this->select($this->sql(self::D . 'meisai_Bihfki3'), ['daibun' => $dai, 'chubun' => $chu, 'syobun' => $syo]);

                return $rows === [] ? null : (string) ($rows[count($rows) - 1]['bihfki'] ?? '');
            }),
            'syosituSiyour' => function (int $y, int $r, int $e, string $s, string $h) {
                $rows = $this->select($this->sql(self::D . 'meisai_SyosituSiyour'), ['ynendo' => $y, 'yrenbn' => $r, 'yoyeda' => $e, 'syosis' => $s, 'syohey' => $h]);

                return $rows === [] ? null : (int) round((float) $rows[count($rows) - 1]['siyour']);
            },
        ];
    }

    /** @return list<array<string, mixed>> */
    public function syosaiList(int $y, int $r): array
    {
        return $this->select($this->sql(self::D . 'meisai_SyosaiList'), ['ynendo' => $y, 'yrenbn' => $r]);
    }

    /** @return list<array<string, mixed>> */
    public function stored(int $y, int $r, int $e): array
    {
        return $this->select($this->sql(self::D . 'meisai_Stored'), ['snendo' => $y, 'srenbn' => $r, 'seieda' => $e]);
    }

    private function memo(string $k, callable $f): mixed
    {
        if (! array_key_exists($k, $this->cache)) {
            $this->cache[$k] = $f();
        }

        return $this->cache[$k];
    }
}
