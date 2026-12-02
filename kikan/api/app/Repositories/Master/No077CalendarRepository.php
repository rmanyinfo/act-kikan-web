<?php

declare(strict_types=1);

namespace App\Repositories\Master;

use App\Exceptions\DbException;
use App\Repositories\Common\BaseRepository;

/**
 * No.77 カレンダマスタ メンテナンス（現行 マスターメンテナンス/calMst）の DB 読み書き
 * 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
 */
class No077CalendarRepository extends BaseRepository
{
    /** 主要施設（現行 _lstSyusise）。施設の選択で「** 【主要施設】」を選ぶと、この10施設をまとめて登録・更新する */
    public const SYUYO_SISECD = ['01', '02', '03', '04', '05', '06', '11', '14', '21', '99'];

    /**
     * 主要施設のカレンダを新規登録したときに、予約状況（f_yoyakujyokyo）の空の行を作る部屋（現行 ResUpdateProc の sSiseCd・sHeyacd。154部屋）
     * 現行のプログラムに直接書かれていた一覧をそのまま移した。
     */
    public const YOYAKUJYOKYO_ROOMS = [
        ['01', '0001'], ['01', '1001'], ['01', '1002'], ['01', '2010'], ['01', '2011'], ['01', '2020'],
        ['01', '2022'], ['01', '2030'], ['01', '2033'], ['01', '2040'], ['01', '2044'], ['01', '2050'],
        ['01', '2055'], ['01', '2060'], ['01', '2066'], ['01', '2070'], ['01', '2077'], ['01', '2080'],
        ['01', '2088'], ['01', '3001'], ['01', '3002'], ['01', '3003'], ['01', '3004'], ['02', '0004'],
        ['02', '1001'], ['02', '2010'], ['02', '2011'], ['02', '2020'], ['02', '2022'], ['02', '2030'],
        ['02', '2033'], ['02', '2040'], ['02', '2044'], ['02', '2050'], ['02', '2055'], ['02', '2060'],
        ['02', '2066'], ['02', '2070'], ['02', '2077'], ['02', '2080'], ['02', '2088'], ['02', '2090'],
        ['02', '2099'], ['02', '2100'], ['02', '2110'], ['02', '3001'], ['02', '3002'], ['02', '3003'],
        ['02', '3004'], ['02', '3005'], ['02', '3006'], ['02', '3007'], ['02', '3008'], ['03', '2001'],
        ['03', '2002'], ['03', '2003'], ['03', '2116'], ['03', '2117'], ['03', '3001'], ['03', '3002'],
        ['03', '4001'], ['03', '4002'], ['03', '4003'], ['03', '4005'], ['03', '4006'], ['03', '5001'],
        ['03', '5002'], ['03', '5003'], ['03', '5004'], ['03', '5105'], ['03', '8201'], ['03', '8202'],
        ['03', '8203'], ['03', '8301'], ['03', '8302'], ['03', '8401'], ['03', '8402'], ['03', '8403'],
        ['03', '8405'], ['03', '8501'], ['03', '8502'], ['03', '8503'], ['03', '8504'], ['03', '8901'],
        ['03', '8902'], ['04', '4014'], ['05', '4015'], ['06', '6001'], ['06', '6301'], ['06', '6306'],
        ['11', '1002'], ['11', '1003'], ['11', '1004'], ['11', '1007'], ['11', '1008'], ['11', '1009'],
        ['11', '1010'], ['11', '1101'], ['11', '1102'], ['11', '2101'], ['11', '2102'], ['11', '2103'],
        ['14', '1401'], ['21', '2001'], ['21', '2002'], ['21', '2003'], ['21', '2004'], ['21', '2005'],
        ['21', '2006'], ['21', '2007'], ['21', '3001'], ['21', '3002'], ['21', '3003'], ['21', '3004'],
        ['21', '3005'], ['21', '3006'], ['21', '3007'], ['21', '3008'], ['21', '4001'], ['21', '4002'],
        ['21', '4003'], ['21', '4004'], ['21', '4005'], ['21', '5001'], ['21', '5002'], ['21', '5003'],
        ['21', '6001'], ['21', '6002'], ['21', '7101'], ['21', '8201'], ['21', '8202'], ['21', '8203'],
        ['21', '8204'], ['21', '8205'], ['21', '8206'], ['21', '8207'], ['21', '8301'], ['21', '8302'],
        ['21', '8303'], ['21', '8304'], ['21', '8305'], ['21', '8306'], ['21', '8307'], ['21', '8308'],
        ['21', '8401'], ['21', '8402'], ['21', '8403'], ['21', '8404'], ['21', '8405'], ['21', '8501'],
        ['21', '8502'], ['21', '8503'], ['21', '8601'], ['21', '8602'],
    ];

    /** @return array<string, mixed>|null */
    public function read(string $sisecd, int $taiym): ?array
    {
        return $this->selectOne($this->sql('Master/No077/calendar_Read'), ['sisecd' => $sisecd, 'taiym' => $taiym]);
    }

    /** @param array<string, int|string> $v */
    public function insert(array $v): int
    {
        return $this->execute(DbException::INSERT, $this->sql('Master/No077/calendar_Insert'), $v);
    }

    /** @param array<string, int|string> $v */
    public function update(array $v): int
    {
        return $this->execute(DbException::UPDATE, $this->sql('Master/No077/calendar_Update'), $v);
    }

    /**
     * 新規登録と更新をまとめて（全部成功したときだけ確定）
     *
     * @param list<array{0: bool, 1: array<string, int|string>}> $rows [新規か, 値]
     */
    public function writeAll(array $rows): void
    {
        $this->transaction(DbException::UPDATE, function () use ($rows) {
            foreach ($rows as [$isNew, $v]) {
                $isNew ? $this->insert($v) : $this->update($v);
            }
        });
    }

    /**
     * 予約状況の空の行を作る（その月の毎日 × 154部屋。あるものは作らない）。追加した件数を返す
     */
    public function createYoyakujyokyo(int $year, int $month): int
    {
        return (int) $this->transaction(DbException::INSERT, function () use ($year, $month) {
            $before = (int) ($this->selectOne($this->sql('Master/No077/yoyakujyokyo_Count'))['cnt'] ?? 0);
            $last = (int) date('t', mktime(0, 0, 0, $month, 1, $year));
            $sql = $this->sql('Master/No077/yoyakujyokyo_Insert');
            for ($d = 1; $d <= $last; $d++) {
                $ymd = $year * 10000 + $month * 100 + $d;
                foreach (self::YOYAKUJYOKYO_ROOMS as [$sisecd, $heyacd]) {
                    $this->execute(DbException::INSERT, $sql, [
                        'taiymd' => $ymd, 'sisecd' => $sisecd, 'heyacd' => $heyacd,
                        'taiymd2' => $ymd, 'sisecd2' => $sisecd, 'heyacd2' => $heyacd,
                    ]);
                }
            }
            $after = (int) ($this->selectOne($this->sql('Master/No077/yoyakujyokyo_Count'))['cnt'] ?? 0);

            return $after - $before;
        });
    }
}