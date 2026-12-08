<?php

declare(strict_types=1);

namespace App\Repositories\WebYoyaku;

use App\Exceptions\DbException;

/**
 * 研修交流センター申込の登録（現行 RV0004：web_siji に 1 行、web_mousikomi に部屋・日・区分ごとに 1 行）
 *
 * 現行は「LOCK TABLE web_mousikomi」のあと、トランザクションを開かずに 1 行ずつ足していた（途中で失敗すると前の行が残る）。
 * ここでは 1 つのトランザクションでまとめて足す（全部入るか、何も入らないか）。
 * 書き込みは WEBYOYAKU_ALLOW_WRITE=true のときだけ（止めているときは WriteDisabledException）。
 * 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（研修交流センター申込）」
 */
class MoushikomiRepository extends WebBaseRepository
{
    /**
     * @param array{entymd:int,enthms:int,wentymd:int,wenthms:int,kokcd:string} $siji
     * @param list<array<string, mixed>>                                          $rows web_mousikomi の 1 行ずつ
     */
    public function insert(array $siji, array $rows): void
    {
        $this->transaction(DbException::INSERT, function () use ($siji, $rows) {
            $this->run(DbException::INSERT, fn () => $this->db()->statement('LOCK TABLE web_mousikomi IN EXCLUSIVE MODE'));
            // 現行：wno は 0、siji は 0（申込）
            $this->insertSiji($siji['entymd'], $siji['enthms'], $siji['wentymd'], $siji['wenthms'], 0, $siji['kokcd'], '0');
            foreach ($rows as $row) {
                $this->execute(DbException::INSERT, $this->sql('WebYoyaku/Moushikomi/web_mousikomi_Insert'), $row);
            }
        });
    }
}
