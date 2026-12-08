<?php

declare(strict_types=1);

namespace App\Repositories\Common\Yoyaku;

use App\Repositories\Common\BaseRepository;
use App\Exceptions\DbException;

/**
 * 見積データの作成（現行 SetMitumoriTable）の DB 読み書き
 *
 *   読み込みは MitumoriSakusei に渡す（請求明細と同じ SQL は Common/Seikyu のものを使う）。マスタは 1 回の処理の中で覚えておく。
 *   書き込み：現行は値を文字にしてつないだ INSERT を 1 行ずつ別に実行し、失敗した行は「データの追加に失敗しました」を出して飛ばしていた。
 *   Web版は値をバインドして 1 つのトランザクションで書く。現行で書けなかった行（数値の列に空・小数、文字の列に長すぎる値）は
 *   書かずに同じメッセージを返す（insertRow）。
 * 2026-12-03 古屋さん依頼「見積：No.8「見積作成」・No.16 見積のみ登録（予約の残り）」
 */
class MitumoriSakuseiRepository extends BaseRepository
{
    private const D = 'Common/Yoyaku/MitumoriSakusei/';

    private const S = 'Common/Seikyu/';

    /** @var array<string, mixed> */
    private array $cache = [];

    /** @var array<string, list<array<string, mixed>>> 表ごとの列の型 */
    private array $cols = [];

    /** @return array<string, mixed>|null */
    public function kyotu(int $ynendo, int $yrenbn): ?array
    {
        return $this->selectOne($this->sql(self::D . 'kyotu_Read'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn]);
    }

    /** @return list<array<string, mixed>> */
    public function syosaiList(int $ynendo, int $yrenbn): array
    {
        return $this->select($this->sql(self::D . 'syosai_List'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn]);
    }

    public function ssOnly(int $ynendo, int $yrenbn): bool
    {
        return (int) ($this->selectOne($this->sql(self::D . 'syosai_SSOnly'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn])['n'] ?? 0) > 0;
    }

    /** @return array<string, callable> MitumoriSakusei の $src */
    public function sources(int $ynendo, int $yrenbn): array
    {
        return [
            'heya' => fn (string $s, string $h) => $this->memo("heya|$s|$h", fn () => $this->selectOne($this->sql(self::S . 'meisai_Heya'), ['sisecd' => $s, 'heyacd' => $h])),
            'heya2' => fn (string $s, string $h, int $ymd) => $this->memo("heya2|$s|$h|$ymd", fn () => $this->selectOne($this->sql(self::D . 'heya_Read2'),
                ['siyoub1' => $ymd, 'siyoub2' => $ymd, 'siyoub3' => $ymd, 'sisecd' => $s, 'heyacd' => $h])),
            'heyashiyoryo' => fn (string $s, string $h) => $this->memo("hs|$s|$h", fn () => $this->selectOne($this->sql(self::S . 'meisai_Heyashiyoryo'), ['sisecd' => $s, 'heyacd' => $h])),
            'bihin' => fn (int $e, int $type) => $this->select($this->sql(self::S . ($type === 1 ? 'meisai_BihinList' : 'meisai_ZatuList')), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn, 'yoyeda' => $e]),
            'syositu' => fn (int $e) => $this->select($this->sql(self::D . 'syositu_List'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn, 'yoyeda' => $e]),
            'supports' => fn () => $this->select($this->sql(self::D . 'supports_List3'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn]),
            'bihsybName' => fn (string $cd) => $this->memo("bihsyb|$cd", function () use ($cd) {
                $r = $this->selectOne($this->sql(self::S . 'meisai_Bihsyb'), ['cd' => $cd]);

                return $r === null ? null : rtrim((string) ($r['nihong'] ?? ''), ' ');
            }),
            'bihinkyotu' => fn (int $syosyb, string $dai, string $chu, string $syo, int $kika, string $hs, string $hh) => $this->memo("bk|$syosyb|$dai|$chu|$syo|$kika|$hs|$hh",
                fn () => $this->selectOne($this->sql(self::S . 'meisai_Bihinkyotu'), ['syosyb' => $syosyb, 'daibun' => $dai, 'chubun' => $chu, 'syobun' => $syo, 'kikacd' => $kika, 'hsiscd' => $hs, 'hheycd' => $hh])),
        ];
    }

    /** @return array{newno: int, maxno: int}|null */
    public function saibanLock(): ?array
    {
        $r = $this->selectOne($this->sql(self::D . 'saiban_Lock'));

        return $r === null ? null : ['newno' => (int) $r['newno'], 'maxno' => (int) $r['maxno']];
    }

    public function saibanUpdate(int $newno, int $today): int
    {
        return $this->execute(DbException::UPDATE, $this->sql(self::D . 'saiban_Update'), ['newno' => $newno, 'rewymd' => $today]);
    }

    /**
     * 1 行を書く。現行の文字の INSERT で失敗する値なら書かずに false
     *
     * @param array<string, mixed> $row 列名 => 値（null は現行の DBNull＝空の文字）
     */
    public function insertRow(string $table, array $row): bool
    {
        $cols = $this->columns($table);
        $params = [];
        foreach ($cols as $c) {
            $name = $c['column_name'];
            if (! array_key_exists($name, $row)) {
                continue;
            }
            $v = $row[$name];
            $s = $v === null ? '' : (is_float($v) ? self::dotnet($v) : (string) $v);
            if ($c['data_type'] === 'integer') {
                if (preg_match('/^\s*[+-]?\d+\s*$/', $s) !== 1) {
                    return false;
                }
                $params[$name] = (int) trim($s);
            } else {
                $max = $c['character_maximum_length'];
                if ($max !== null && mb_strlen(rtrim($s, ' ')) > (int) $max) {
                    return false;
                }
                $params[$name] = $s;
            }
        }
        $names = array_keys($params);
        $sql = 'INSERT INTO ' . $table . ' (' . implode(', ', $names) . ') VALUES (' . implode(', ', array_map(static fn ($n) => ':' . $n, $names)) . ')';
        $this->execute(DbException::INSERT, $sql, $params);

        return true;
    }

    /** @return list<array<string, mixed>> */
    private function columns(string $table): array
    {
        return $this->cols[$table] ??= $this->select($this->sql(self::D . 'cols'), ['t' => $table]);
    }

    /** .NET の Double.ToString（15 けた） */
    private static function dotnet(float $v): string
    {
        $s = sprintf('%.15G', $v);

        return str_contains($s, '.') ? rtrim(rtrim($s, '0'), '.') : $s;
    }

    public function tx(callable $fn): mixed
    {
        return $this->transaction(DbException::INSERT, $fn);
    }

    private function memo(string $k, callable $f): mixed
    {
        if (! array_key_exists($k, $this->cache)) {
            $this->cache[$k] = $f();
        }

        return $this->cache[$k];
    }
}
