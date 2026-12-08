<?php

declare(strict_types=1);

namespace App\Repositories\WebYoyaku;

use App\Exceptions\DbException;
use App\Repositories\Common\BaseRepository;

/**
 * Web予約の Repository の共通の型
 *
 * 基幹の BaseRepository と同じ決まり（SQL は resources/sql/WebYoyaku/ に 1 本ずつ、バインドで渡す、
 * DB のエラーは DbException）で、つなぐ先だけを Web予約 DB（pgsql_web＝web_actdb2022）にする。
 * 書き込みは .env の WEBYOYAKU_ALLOW_WRITE=true のときだけ（基幹の KIKAN_ALLOW_WRITE とは別）。
 * 基幹側の表（f_yoyakujyokyo・f_yoyakukyotu・m_kokyaku・f_tanto）を読むときは、基幹の BaseRepository を使う（読むだけ）。
 *
 * 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（土台）」
 */
abstract class WebBaseRepository extends BaseRepository
{
    protected ?string $connection = 'pgsql_web';

    protected function allowWrite(): bool
    {
        return (bool) config('webyoyaku.allow_write');
    }
    /**
     * 指示DB（web_siji）に 1 行足す。申込（RV0004・DC0003）とキャンセル（ST0003）で使う。トランザクションの中で呼ぶ。
     *
     * 現行は sprintf("... %d ...", ..., $clientcd) で入れていたため、kokcd は数字にした形（000123 → 123）で入っている。
     * 連携バッチが読む値なので、同じ形にする（web_mousikomi の kokcd は 000123 のまま）。
     *
     * @param '0'|'1'|'2' $siji 0 申込、1 キャンセル受付、2 キャンセル停止受付
     */
    protected function insertSiji(int $entymd, int $enthms, int $wentymd, int $wenthms, int $wno, string $kokcd, string $siji): void
    {
        $this->execute(DbException::INSERT, $this->sql('WebYoyaku/Common/web_siji_Insert'), [
            'entymd' => $entymd, 'enthms' => $enthms, 'wentymd' => $wentymd, 'wenthms' => $wenthms, 'wno' => $wno,
            'kokcd' => (string) (int) $kokcd, 'siji' => $siji,
        ]);
    }
}
