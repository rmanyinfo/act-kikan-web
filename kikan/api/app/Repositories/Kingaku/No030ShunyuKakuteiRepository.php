<?php

declare(strict_types=1);

namespace App\Repositories\Kingaku;

use App\Exceptions\DbException;
use App\Repositories\Common\BaseRepository;

/**
 * No.30 収入確定（現行 Act.Kakutei.ShunyuKakutei の FormShunyuKakutei）の DB の読み書き
 *
 * SQL は resources/sql/Kingaku/No030/。現行の SQL リソースはそのまま写し、文字で埋め込んでいた所はバインドにした。
 * 現行の DBUtil.LoadDataTable と同じく「SELECT * FROM (SQL) AS Q WHERE 条件 ORDER BY 並び」で読む。
 * 2026-12-04 古屋さん依頼「お金：No.30 収入確定」
 */
class No030ShunyuKakuteiRepository extends BaseRepository
{
    private const D = 'Kingaku/No030/';

    public function tx(string $kind, callable $fn): mixed
    {
        return $this->transaction($kind, $fn);
    }

    /**
     * 一覧（f_seikyu_ReadKakutei）
     *
     * @param array<string, mixed> $params
     * @return list<array<string, mixed>>
     */
    public function readKakutei(string $where, array $params, string $order): array
    {
        return $this->select($this->wrap($this->sql(self::D . 'shunyu_ReadKakutei'), $where, $order), $params);
    }

    /**
     * その他使用料日計表（f_seikyu_ReadNikkeiBessi1）
     *
     * @return list<array<string, mixed>>
     */
    public function readBessi1(string $date): array
    {
        return $this->select($this->wrap($this->sql(self::D . 'shunyu_ReadNikkeiBessi1'), '確定処理日 = :d', '確定処理日, 顧客コード'), ['d' => $date]);
    }

    /** 最新収入確定済日（無ければ 0） */
    public function endymdMax(): int
    {
        return (int) ($this->selectOne($this->sql(self::D . 'kakymd_Max'))['endymd'] ?? 0);
    }

    /** @return list<int> 確定未処理の利用終了日（新しい順） */
    public function mikakuteiDays(int $maxymd): array
    {
        return array_map(fn ($r) => (int) $r['endymd'], $this->select($this->sql(self::D . 'mikakutei_Days'), ['maxymd' => $maxymd]));
    }

    /** @return list<int> 確定取消中の利用終了日（新しい順） */
    public function torikesiDays(): array
    {
        return array_map(fn ($r) => (int) $r['endymd'], $this->select($this->sql(self::D . 'torikesi_Days')));
    }

    /** f_yoyakukyotu_CheckMishoriKonzai の件数 */
    public function konzaiCount(int $endymd, int $kakflg): int
    {
        return (int) ($this->selectOne($this->sql(self::D . 'yoyakukyotu_CheckMishoriKonzai'), ['endymd' => $endymd, 'kakflg' => $kakflg])['件数'] ?? 0);
    }

    /** f_nyukin_sum：予約番号（年度2桁＋連番5桁）の入金のサポートサービス預り金の合計 */
    public function nyukinSazukin(string $yoybn): float
    {
        $r = $this->selectOne($this->sql(self::D . 'nyukin_Sum'), ['yoybn' => $yoybn]) ?? [];

        return (float) ($r['nyukinzg'] ?? $r['nyukinZG'] ?? 0);
    }

    /** f_yoyakukyotu_CheckMiseisan：精算請求がないデータの件数 */
    public function miseisanCount(int $endymd): int
    {
        return (int) ($this->selectOne($this->sql(self::D . 'yoyakukyotu_CheckMiseisan'), ['endymd' => $endymd])['件数'] ?? 0);
    }

    /** f_yoyakukyotu_kakymd：その利用終了日に確定済があるか */
    public function kakuteiExists(int $endymd): bool
    {
        return $this->select($this->sql(self::D . 'kakutei_Exists'), ['endymd' => $endymd]) !== [];
    }

    /** f_seikyu_SyunyuKakutei（今回確定分） */
    public function kakutei(int $endymd): int
    {
        return $this->execute(DbException::UPDATE, $this->sql(self::D . 'shunyu_Kakutei'), ['endymd' => $endymd]);
    }

    /** f_seikyu_SyunyuSaiKakutei（再確定分） */
    public function saiKakutei(int $endymd): int
    {
        return $this->execute(DbException::UPDATE, $this->sql(self::D . 'shunyu_SaiKakutei'), ['endymd' => $endymd]);
    }

    /** f_yoyakukyotu_UpdateKakutei（収入チェック表のあと処理中に） */
    public function updateShori(int $ynendo, int $yrenbn): int
    {
        return $this->execute(DbException::UPDATE, $this->sql(self::D . 'yoyakukyotu_UpdateKakutei'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn]);
    }

    public function torikesi(int $ynendo, int $yrenbn): int
    {
        return $this->execute(DbException::UPDATE, $this->sql(self::D . 'yoyakukyotu_Torikesi'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn]);
    }

    /** @param array<string, mixed> $p */
    public function idojyohouskInsert(array $p): void
    {
        $this->execute(DbException::INSERT, $this->sql(self::D . 'idojyohousk_Insert'), $p);
    }

    /** 現行 DBUtil.LoadDataTable：条件が無ければ包まない */
    private function wrap(string $sql, string $where, string $order): string
    {
        if ($where === '' && $order === '') {
            return $sql;
        }
        $s = "SELECT * FROM (\n{$sql}\n) AS Q";
        if ($where !== '') {
            $s .= " WHERE {$where}";
        }
        if ($order !== '') {
            $s .= " ORDER BY {$order}";
        }

        return $s;
    }
}
