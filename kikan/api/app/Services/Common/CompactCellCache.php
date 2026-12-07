<?php

declare(strict_types=1);

namespace App\Services\Common;

use DateInterval;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use Psr\SimpleCache\CacheInterface;

/**
 * 帳票（CellReport）のセルを置いておく場所。書き終わったページのセルを、文字にまとめて小さくする
 *
 * 2026/12/07 太田さん回答 No.103（Excel はひと月まで）のあと、No.31 イベント一覧表のひと月分（828 行・76 ページ）の Excel が
 * メモリの上限（512M）を超えていた。1 ページは 6,363 セル（結合の中のセルが 5,569）で、PhpSpreadsheet はセル 1 つを
 * 物（Cell と IgnoredErrors）として持つため、1 セル約 800 バイト・76 ページで約 380MB になっていた。
 * 上限を上げずに、出す Excel の中身は変えずに軽くするため：
 *   ・書き終わったページ（compact を呼んだとき）のセルを serialize した文字にする
 *   ・同じ文字（中身の無い、同じ書式のセル。どのページにもたくさんある）は 1 つを共有する
 *   ・読むときは文字から物に戻す（PhpSpreadsheet の決まった使い方。Settings::setCache の PSR-16）
 * まだ書いているページのセルは物のまま（書いた値は PhpSpreadsheet がこの場所へ戻す）
 */
final class CompactCellCache implements CacheInterface
{
    /** 物のままにしておくセルの数（これを超えたら小さくする。1 ページは多くて 7,000 セルほど） */
    private const LIVE_MAX = 20000;

    /** @var array<string, mixed> 物、または serialize した文字 */
    private array $data = [];

    /** @var array<string, string> 同じ文字を 1 つにするための表 */
    private array $pool = [];

    /** @var array<string, true> まだ物のままのキー */
    private array $live = [];

    /** 物のままのセルを全部、文字にする（ページを閉じたときに呼ぶ） */
    public function compact(): void
    {
        foreach ($this->live as $key => $_) {
            $v = $this->data[$key] ?? null;
            if ($v instanceof Cell) {
                // 今のセル（PhpSpreadsheet が手元に持っているもの）はシートにつながっている。写しを外して文字にする
                $v = clone $v;
                $v->detach();
                $s = serialize($v);
                $this->data[$key] = $this->pool[$s] ??= $s;
            }
        }
        $this->live = [];
    }

    public function get(string $key, mixed $default = null): mixed
    {
        if (! array_key_exists($key, $this->data)) {
            return $default;
        }
        $v = $this->data[$key];
        if (is_string($v)) {
            // 文字にしたセルは、そのたびに物に戻す（戻した物は、PhpSpreadsheet が書き換えたときに set で戻ってくる）
            return unserialize($v);
        }

        return $v;
    }

    public function set(string $key, mixed $value, null|int|DateInterval $ttl = null): bool
    {
        $this->data[$key] = $value;
        if ($value instanceof Cell) {
            $this->live[$key] = true;
            if (count($this->live) >= self::LIVE_MAX) {
                // Excel を書き出すときにも PhpSpreadsheet がセルを書き戻す。物のままのセルが増えすぎないよう、ここでも小さくする
                $this->compact();
            }
        }

        return true;
    }

    public function delete(string $key): bool
    {
        unset($this->data[$key], $this->live[$key]);

        return true;
    }

    public function clear(): bool
    {
        $this->data = [];
        $this->pool = [];
        $this->live = [];

        return true;
    }

    public function getMultiple(iterable $keys, mixed $default = null): iterable
    {
        $out = [];
        foreach ($keys as $key) {
            $out[$key] = $this->get($key, $default);
        }

        return $out;
    }

    public function setMultiple(iterable $values, null|int|DateInterval $ttl = null): bool
    {
        foreach ($values as $key => $value) {
            $this->set((string) $key, $value);
        }

        return true;
    }

    public function deleteMultiple(iterable $keys): bool
    {
        foreach ($keys as $key) {
            $this->delete($key);
        }

        return true;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->data);
    }
}
