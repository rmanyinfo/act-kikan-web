<?php

declare(strict_types=1);

namespace App\Repositories\Kingaku;

use App\Exceptions\DbException;
use App\Repositories\Common\BaseRepository;

/**
 * No.29 入金確定（現行 Act.Kakutei.NyukinKakutei の FormNyukinKakutei）の DB の読み書き
 *
 * SQL は resources/sql/Kingaku/No029/。現行の SQL リソースはそのまま写し、文字で埋め込んでいた所はバインドにした。
 * 現行の DBUtil.LoadDataTable と同じく「SELECT * FROM (SQL) AS Q WHERE 条件 ORDER BY 並び」で読む。
 * 2026-12-04 古屋さん依頼「お金：No.29 入金確定」
 */
class No029NyukinKakuteiRepository extends BaseRepository
{
    private const D = 'Kingaku/No029/';

    public function tx(string $kind, callable $fn): mixed
    {
        return $this->transaction($kind, $fn);
    }

    /**
     * 一覧（f_nyukin_ReadData）・入金日計表（f_nyukin_ReadNikkei）
     *
     * @param string               $name  nyukin_ReadData / nyukin_ReadNikkei
     * @param int                  $maeymd 0 でなければ「前日未確定含む」：利用終了日がその日の「別紙のとおり」を外す（現行 @MAEYMD）
     * @param string               $where Q の列で書いた条件（値はバインド）
     * @param array<string, mixed> $params
     * @return list<array<string, mixed>>
     */
    public function readNyukin(string $name, int $maeymd, string $where, array $params, string $order): array
    {
        $sql = $this->sql(self::D . $name);
        if ($maeymd > 0) {
            $sql = str_replace('@MAEYMD', " And Not (f_yoyakukyotu.moyonm = '別紙のとおり' AND f_yoyakukyotu.endymd = :maeymd)", $sql);
            $params['maeymd'] = $maeymd;
        } else {
            $sql = str_replace('@MAEYMD', '', $sql);
        }

        return $this->select($this->wrap($sql, $where, $order), $params);
    }

    /**
     * 入金日計表（財団分）・その他使用料日計表・その他使用料集計詳細
     *
     * @param array<string, mixed> $params
     * @return list<array<string, mixed>>
     */
    public function readPlain(string $name, string $where, array $params, string $order): array
    {
        return $this->select($this->wrap($this->sql(self::D . $name), $where, $order), $params);
    }

    /** 入金日計表の総ページ数に足す行数（f_nyukin_ReadCount） */
    public function readCount(int $nyuymd): int
    {
        return count($this->select($this->sql(self::D . 'nyukin_ReadCount'), ['nyuymd' => $nyuymd]));
    }

    /** 最新入金確定済日（無ければ 0） */
    public function kakymdMax(): int
    {
        return (int) ($this->selectOne($this->sql(self::D . 'kakymd_Max'))['kakymd'] ?? 0);
    }

    /** @return list<int> 確定未処理の入金日（新しい順） */
    public function mikakuteiDays(int $kakymd): array
    {
        return array_map(fn ($r) => (int) $r['nyuymd'], $this->select($this->sql(self::D . 'mikakutei_Days'), ['kakymd' => $kakymd]));
    }

    /** @return list<int> 確定取消中の日（新しい順） */
    public function torikesiDays(): array
    {
        return array_map(fn ($r) => (int) $r['kakymd'], $this->select($this->sql(self::D . 'torikesi_Days')));
    }

    public function updateShoriDisp(int $kakymd): int
    {
        return $this->execute(DbException::UPDATE, $this->sql(self::D . 'nyukin_UpdateShoriDisp'), ['kakymd' => $kakymd]);
    }

    public function updateStart(int $nnendo, int $nrenbn, int $kakymd): int
    {
        return $this->execute(DbException::UPDATE, $this->sql(self::D . 'nyukin_UpdateStart'),
            ['kakymd' => $kakymd, 'rewymd' => $kakymd, 'nnendo' => $nnendo, 'nrenbn' => $nrenbn]);
    }

    public function kakutei(int $nnendo, int $nrenbn, int $kakymd): int
    {
        return $this->execute(DbException::UPDATE, $this->sql(self::D . 'nyukin_Kakutei'),
            ['kakymd' => $kakymd, 'rewymd' => $kakymd, 'nnendo' => $nnendo, 'nrenbn' => $nrenbn]);
    }

    public function torikesi(int $nnendo, int $nrenbn): int
    {
        return $this->execute(DbException::UPDATE, $this->sql(self::D . 'nyukin_Torikesi'), ['nnendo' => $nnendo, 'nrenbn' => $nrenbn]);
    }

    public function jogai(int $nnendo, int $nrenbn): int
    {
        return $this->execute(DbException::UPDATE, $this->sql(self::D . 'nyukin_Jogai'), ['nnendo' => $nnendo, 'nrenbn' => $nrenbn]);
    }

    /** @param array<string, mixed> $p */
    public function idojyohounkInsert(array $p): void
    {
        $this->execute(DbException::INSERT, $this->sql(self::D . 'idojyohounk_Insert'), $p);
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
