<?php

declare(strict_types=1);

namespace App\Repositories\WebYoyaku\Batch;

use App\Exceptions\DbException;
use App\Repositories\WebYoyaku\WebBaseRepository;

/**
 * No.91 空き状況更新・No.92 空き状況前後更新（現行 ResInfCnvProc・ResInfCnvBAProc）の Web予約 DB 側（web_akisuu・web_mousikomi）
 *
 * 基幹側（f_yoyakujyokyo を数える）は No091_092AkisuuKikanRepository。SQL は resources/sql/WebYoyaku/Batch/No091_092/。
 * 2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」
 */
class No091_092AkisuuWebRepository extends WebBaseRepository
{
    private const D = 'WebYoyaku/Batch/No091_092/';

    public function tx(callable $fn): mixed
    {
        return $this->transaction(DbException::UPDATE, $fn);
    }

    /** 未処理の直前割引の申込の数（今日より後の利用日） */
    public function dcMisyori(int $today): int
    {
        return (int) ($this->selectOne($this->sql(self::D . 'web_mousikomi_ReadDcMisyori'), ['today' => $today])['cnt'] ?? 0);
    }

    public function deleteAll(): int
    {
        return $this->execute(DbException::DELETE, $this->sql(self::D . 'web_akisuu_DeleteAll'));
    }

    public function deleteMade(int $today): int
    {
        return $this->execute(DbException::DELETE, $this->sql(self::D . 'web_akisuu_DeleteMade'), ['today' => $today]);
    }

    public function deleteDay(int $taiymd): int
    {
        return $this->execute(DbException::DELETE, $this->sql(self::D . 'web_akisuu_DeleteDay'), ['taiymd' => $taiymd]);
    }

    public function insert(int $taiymd): void
    {
        $this->execute(DbException::INSERT, $this->sql(self::D . 'web_akisuu_Insert'), ['taiymd' => $taiymd]);
    }

    public function updateCnt(int $taiymd, int $acnt, int $pcnt, int $ncnt): int
    {
        return $this->execute(DbException::UPDATE, $this->sql(self::D . 'web_akisuu_UpdateCnt'),
            ['taiymd' => $taiymd, 'acnt' => $acnt, 'pcnt' => $pcnt, 'ncnt' => $ncnt]);
    }
}
