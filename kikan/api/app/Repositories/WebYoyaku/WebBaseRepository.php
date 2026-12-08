<?php

declare(strict_types=1);

namespace App\Repositories\WebYoyaku;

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
}
