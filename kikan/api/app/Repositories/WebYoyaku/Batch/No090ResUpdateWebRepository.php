<?php

declare(strict_types=1);

namespace App\Repositories\WebYoyaku\Batch;

use App\Exceptions\DbException;
use App\Repositories\WebYoyaku\WebBaseRepository;

/**
 * No.90 Web予約基幹登録（現行 ResUpdateProc）の Web予約 DB 側の読み書き（web_siji・web_mousikomi）
 *
 * SQL は resources/sql/WebYoyaku/Batch/No090/。書き込みは WEBYOYAKU_ALLOW_WRITE=true のときだけ（WebBaseRepository）。
 * 2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」
 */
class No090ResUpdateWebRepository extends WebBaseRepository
{
    private const D = 'WebYoyaku/Batch/No090/';

    public function tx(callable $fn): mixed
    {
        return $this->transaction(DbException::UPDATE, $fn);
    }

    /** @return list<array<string, mixed>> 未処理の指示（現行 sSQL0） */
    public function sijiMisyori(): array
    {
        return $this->select($this->sql(self::D . 'web_siji_ReadMisyori'));
    }

    /** @return array<string, mixed>|null 指示の申込をまとめた 1 件（現行は 2 行以上あっても先頭だけを使っていた） */
    public function mousikomiMatome(int $wentymd, int $wenthms, string $kokcd): ?array
    {
        return $this->selectOne($this->sql(self::D . 'web_mousikomi_ReadMatome'),
            ['wentymd' => $wentymd, 'wenthms' => $wenthms, 'kokcd' => $kokcd]);
    }

    /** @return list<array<string, mixed>> 申込の区分 */
    public function mousikomiKubun(int $wentymd, int $wenthms, string $kokcd): array
    {
        return $this->select($this->sql(self::D . 'web_mousikomi_ReadKubun'),
            ['wentymd' => $wentymd, 'wenthms' => $wenthms, 'kokcd' => $kokcd]);
    }

    /** @return list<array<string, mixed>> キャンセル・キャンセル取消をする申込 */
    public function mousikomiCancel(int $wentymd, int $wenthms, string $kokcd, int $wno): array
    {
        return $this->select($this->sql(self::D . 'web_mousikomi_ReadCancel'),
            ['wentymd' => $wentymd, 'wenthms' => $wenthms, 'kokcd' => $kokcd, 'wno' => $wno]);
    }

    public function updateYoyano(int $wentymd, int $wenthms, string $kokcd, int $ynendo, int $yrenbn): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'web_mousikomi_UpdateYoyano'),
            ['wentymd' => $wentymd, 'wenthms' => $wenthms, 'kokcd' => $kokcd, 'ynendo' => $ynendo, 'yrenbn' => $yrenbn]);
    }

    public function updateNg(int $wentymd, int $wenthms, int $wno, string $kokcd): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'web_mousikomi_UpdateNg'),
            ['wentymd' => $wentymd, 'wenthms' => $wenthms, 'wno' => $wno, 'kokcd' => $kokcd]);
    }

    /**
     * 指示を処理済みにする。読んだ行の値をそのまま条件にする（kokcd も web_siji に入っている形のまま）
     *
     * @param array<string, mixed> $siji web_siji の 1 行
     * @return int 済みにした行の数
     */
    public function updateSumi(array $siji): int
    {
        return $this->execute(DbException::UPDATE, $this->sql(self::D . 'web_siji_UpdateSumi'), [
            'entymd' => $siji['entymd'], 'enthms' => $siji['enthms'], 'wentymd' => $siji['wentymd'], 'wenthms' => $siji['wenthms'],
            'kokcd' => $siji['kokcd'], 'siji' => $siji['siji'], 'wno' => $siji['wno'],
        ]);
    }
}
