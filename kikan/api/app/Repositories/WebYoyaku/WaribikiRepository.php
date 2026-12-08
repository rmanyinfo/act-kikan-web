<?php

declare(strict_types=1);

namespace App\Repositories\WebYoyaku;

use App\Exceptions\DbException;

/**
 * 直前割引予約の登録（現行 DC0003：web_akisuu・web_mousikomi をロックし、空きを確かめてから
 * web_siji に 1 行、web_mousikomi に区分ごとに 1 行足し、web_akisuu の空き室数を減らす）
 *
 * 現行はトランザクションを開かずに LOCK TABLE をしていた（PostgreSQL ではトランザクションの外のロックは効かない）うえ、
 * 書き込みの失敗の確かめ（$result &= …）も効いていなかった。ここでは 1 つのトランザクションでロック・確かめ・書き込みをする。
 * 書き込みは WEBYOYAKU_ALLOW_WRITE=true のときだけ（止めているときは何も読まずに WriteDisabledException）。
 * 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（直前割引予約・予約状況）」
 */
class WaribikiRepository extends WebBaseRepository
{
    /**
     * @param callable(list<array<string, mixed>>): list<string> $check ロックしたあとの web_akisuu を見て、受け付けない理由を返す
     * @param array{entymd:int,enthms:int,wentymd:int,wenthms:int,kokcd:string} $siji
     * @param list<array<string, mixed>>  $rows web_mousikomi の 1 行ずつ
     * @param list<array{taiymd:int,a:int,p:int,n:int}> $decs 空き室数を減らす日
     * @return list<string> 受け付けない理由（空なら登録した）
     */
    public function regist(callable $check, array $siji, array $rows, array $decs): array
    {
        return $this->transaction(DbException::INSERT, function () use ($check, $siji, $rows, $decs) {
            $this->run(DbException::INSERT, fn () => $this->db()->statement('LOCK TABLE web_akisuu IN EXCLUSIVE MODE'));
            $this->run(DbException::INSERT, fn () => $this->db()->statement('LOCK TABLE web_mousikomi IN EXCLUSIVE MODE'));
            // 空き室データ（DC0001 の表と同じ読み方）
            $emsg = $check($this->select($this->sql('WebYoyaku/Kensaku/web_akisuu_ReadList')));
            if ($emsg !== []) {
                return $emsg;
            }
            // 現行：wno は 0、siji は 0（申込）
            $this->insertSiji($siji['entymd'], $siji['enthms'], $siji['wentymd'], $siji['wenthms'], 0, $siji['kokcd'], '0');
            foreach ($rows as $row) {
                $this->execute(DbException::INSERT, $this->sql('WebYoyaku/Waribiki/web_mousikomi_Insert'), $row);
            }
            foreach ($decs as $d) {
                $this->execute(DbException::UPDATE, $this->sql('WebYoyaku/Waribiki/web_akisuu_UpdateCnt'), $d);
            }

            return [];
        });
    }
}
