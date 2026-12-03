<?php

declare(strict_types=1);

namespace App\Repositories\Master;

use App\Exceptions\DbException;
use App\Repositories\Common\BaseRepository;

/**
 * No.95 予約状況作成処理（現行 基幹管理用プログラムソース/予約状況作成処理 の f_yoyakujyokyoTK）の DB の読み書き
 * 2026-12-04 古屋さん依頼「取りこぼし一覧」
 */
class No095JyokyoSakuseiRepository extends BaseRepository
{
    /**
     * 足す施設・部屋（現行の Form1.vb に書いてある sSiseCd・sHeyacd の 154 組をそのまま）
     *
     * @var list<array{0:string,1:string}>
     */
    // 2026-12-04 古屋さん依頼「通し確認」：No.77 カレンダマスタの予約状況の部屋（現行 ResUpdateProc）と 154 組とも同じだったので、そちらを使う
    public const PAIRS = No077CalendarRepository::YOYAKUJYOKYO_ROOMS;

    public function tx(callable $fn): mixed
    {
        return $this->transaction(DbException::INSERT, $fn);
    }

    public function count(): int
    {
        return (int) ($this->selectOne($this->sql('Master/No095/jyokyo_Count'))['n'] ?? 0);
    }

    /** 期間の日 × 154 組の空の行を足す（もうある行は足さない）。$sta・$end は yyyy-mm-dd */
    public function insert(string $sta, string $end): int
    {
        $arr = static fn (int $i): string => '{' . implode(',', array_map(static fn (array $p): string => '"' . $p[$i] . '"', self::PAIRS)) . '}';

        return $this->execute(DbException::INSERT, $this->sql('Master/No095/jyokyo_Insert'), ['sta' => $sta, 'end' => $end, 'sise' => $arr(0), 'heya' => $arr(1)]);
    }
}
