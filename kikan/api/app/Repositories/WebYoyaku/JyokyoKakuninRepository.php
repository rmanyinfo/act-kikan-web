<?php

declare(strict_types=1);

namespace App\Repositories\WebYoyaku;

use App\Exceptions\DbException;

/**
 * 予約状況確認（現行 ST0001〜ST0003）の web_mousikomi の読み書き
 *
 * キャンセルの受付（ST0003）は、現行はトランザクションを開かずに LOCK TABLE をしていた（効いていない）。
 * ここでは 1 つのトランザクションで web_mousikomi をロックし、ステータスを変え、web_siji に足す。
 * 書き込みは WEBYOYAKU_ALLOW_WRITE=true のときだけ。
 * 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（直前割引予約・予約状況）」
 */
class JyokyoKakuninRepository extends WebBaseRepository
{
    /** 利用者の申込（開催日の新しい順。現行 ST0001・ST0002） @return list<array<string, mixed>> */
    public function list(string $kokcd): array
    {
        return $this->select($this->sql('WebYoyaku/JyokyoKakunin/web_mousikomi_ReadList'), ['kokcd' => $kokcd]);
    }

    /** メールの文に使う並び（開催日・区分・施設・部屋の順。現行 ST0003） @return list<array<string, mixed>> */
    public function listForMail(string $kokcd): array
    {
        return $this->select($this->sql('WebYoyaku/JyokyoKakunin/web_mousikomi_ReadMail'), ['kokcd' => $kokcd]);
    }

    /**
     * キャンセル受付（0 → 2、指示 1）とキャンセル停止受付（2 → 3、指示 2）
     *
     * @param list<array{wentymd:int,wenthms:int,wno:int}> $assign
     * @param list<array{wentymd:int,wenthms:int,wno:int}> $stop
     */
    public function cancel(string $kokcd, int $ymd, int $hms, array $assign, array $stop): void
    {
        $this->transaction(DbException::UPDATE, function () use ($kokcd, $ymd, $hms, $assign, $stop) {
            $this->run(DbException::UPDATE, fn () => $this->db()->statement('LOCK TABLE web_mousikomi IN EXCLUSIVE MODE'));
            foreach ([['1', 0, 2, $assign], ['2', 2, 3, $stop]] as [$siji, $from, $to, $keys]) {
                foreach ($keys as $k) {
                    $this->execute(DbException::UPDATE, $this->sql('WebYoyaku/JyokyoKakunin/web_mousikomi_UpdateCancel'),
                        ['to' => $to, 'from' => $from, 'kokcd' => $kokcd] + $k);
                    // 現行は、ステータスが変わらなかった（すでに変わっていた）ときも指示を足していた。同じにする
                    $this->insertSiji($ymd, $hms, $k['wentymd'], $k['wenthms'], $k['wno'], $kokcd, $siji);
                }
            }
        });
    }
}
