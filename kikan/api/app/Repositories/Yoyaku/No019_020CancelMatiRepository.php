<?php

declare(strict_types=1);

namespace App\Repositories\Yoyaku;

use App\Exceptions\DbException;
use App\Repositories\Common\BaseRepository;

/**
 * キャンセル待ち（No.19 キャンセル待ち入力・No.20 キャンセル待ち照会）の DB 読み書き
 *
 * 現行は値を文字列でつないでいたが、Web版はすべてバインドで渡す。
 * 2026-12-03 古屋さん依頼「予約の残り No.19・20 キャンセル待ち」
 */
class No019_020CancelMatiRepository extends BaseRepository
{
    private const D = 'Yoyaku/No019_020/';

    /** @return list<array<string, mixed>> */
    public function tantoCombo(): array
    {
        return $this->select($this->sql(self::D . 'tanto_Combo'));
    }

    /** @return list<array<string, mixed>> */
    public function shisetuCombo(): array
    {
        return $this->select($this->sql(self::D . 'shisetu_Combo'));
    }

    /** @return list<array<string, mixed>> */
    public function heyaCombo(string $sisecd): array
    {
        return $this->select($this->sql(self::D . 'heya_Combo'), ['sisecd' => $sisecd]);
    }

    /** @return array<string, mixed>|null */
    public function kokyaku(string $kokcd): ?array
    {
        return $this->selectOne($this->sql(self::D . 'kokyaku_Read'), ['kokcd' => $kokcd]);
    }

    /** @return list<array<string, mixed>> */
    public function renraku(string $kokcd): array
    {
        return $this->select($this->sql(self::D . 'renraku_Combo'), ['kokcd' => $kokcd]);
    }

    /** @return array<string, mixed>|null */
    public function read(int $enttim): ?array
    {
        return $this->selectOne($this->sql(self::D . 'cancelmati_Read19'), ['enttim' => $enttim]);
    }

    /**
     * 照会の一覧（現行 Search_Syori の条件。並びは入力日時＝現行は並びを決めていなかった）
     *
     * @param list<array{0: string, 1: array<string, mixed>}> $where 条件（SQL と値）
     * @return list<array<string, mixed>>
     */
    public function list(array $where): array
    {
        $sql = 'SELECT * FROM (' . $this->sql(self::D . 'cancelmati_Read20') . ') AS Q';
        $p = [];
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', array_column($where, 0));
            foreach ($where as $w) {
                $p += $w[1];
            }
        }

        return $this->select($sql . ' ORDER BY 入力日時', $p);
    }

    /**
     * その日・施設・部屋の予約（現行 Read_CheckYoyaku。並びは指定しない＝現行どおり）
     *
     * @return list<array<string, mixed>>
     */
    public function checkYoyaku(int $siyoub, string $sisecd, string $heyacd): array
    {
        return $this->select($this->sql(self::D . 'check_Yoyaku'), ['siyoub' => $siyoub, 'sisecd' => $sisecd, 'heyacd' => $heyacd]);
    }

    /**
     * その日・施設・部屋のキャンセル待ち（現行 GetCancelMatisu）
     *
     * @return list<array<string, mixed>>
     */
    public function sameRoom(int $siyoub, string $sisecd, string $heyacd): array
    {
        return $this->select($this->sql(self::D . 'cancelmati_Count'), ['siyoub' => $siyoub, 'sisecd' => $sisecd, 'heyacd' => $heyacd]);
    }

    /** @param array<string, mixed> $v */
    public function insert(array $v): void
    {
        $this->transaction(DbException::INSERT, fn () => $this->execute(DbException::INSERT, $this->sql(self::D . 'cancelmati_Insert'), $v));
    }

    /** @param array<string, mixed> $v */
    public function update(array $v): void
    {
        $this->transaction(DbException::UPDATE, fn () => $this->execute(DbException::UPDATE, $this->sql(self::D . 'cancelmati_Update'), $v));
    }

    public function delete(int $enttim): void
    {
        $this->execute(DbException::DELETE, $this->sql(self::D . 'cancelmati_Delete'), ['enttim' => $enttim]);
    }
}
