<?php

declare(strict_types=1);

namespace App\Repositories\Yoyaku;

use App\Exceptions\DbException;
use App\Repositories\Common\BaseRepository;

/**
 * 台帳メモ（No.6 台帳メモ作成・No.7 台帳メモ照会）の DB 読み書き
 *
 * 現行は値を文字列でつないでいたが、Web版はすべてバインドで渡す。
 * 2026-12-03 古屋さん依頼「予約の残り No.6・7 台帳メモ」
 */
class No006_007MemoRepository extends BaseRepository
{
    private const D = 'Yoyaku/No006_007/';

    /** f_memo の列（書くときに使う） */
    public const COLS = ['taiymd', 'tkbn', 'sisecd', 'heyacd', 'inptim', 'inpcd', 'updtim', 'updcd',
        'inpcd1', 'memosyu1', 'tantcd1', 'memo1', 'inpcd2', 'memosyu2', 'tantcd2', 'memo2', 'inpcd3', 'memosyu3', 'tantcd3', 'memo3', 'cmflg'];

    /**
     * コードの一覧（$kind：2＝GetCodeList2・A＝GetCodeListA・3＝GetCodeList3）
     *
     * @return list<array{cd: string, nihong: string}>
     */
    public function codeList(string $cdsyu, string $kind): array
    {
        // 読む SQL：code_List2.sql・code_List3.sql・code_ListA.sql（$kind で選ぶ。名前を組み立てるので全部書いておく）
        return array_map(fn ($r) => ['cd' => (string) $r['cd'], 'nihong' => (string) ($r['nihong'] ?? '')],
            $this->select($this->sql(self::D . 'code_List' . $kind), ['cdsyu' => $cdsyu]));
    }

    /** @return list<array<string, mixed>> No.7 の種別（現行 Read_Syubetu） */
    public function syubetu(): array
    {
        return $this->select($this->sql(self::D . 'syubetu_Search'));
    }

    /**
     * No.7 の一覧（現行 Search_Syori → LoadDataTable：「SELECT * FROM (f_memo_Read) AS Q WHERE …」。
     * 並びは現行の f_memo_Read の ORDER BY を外に付ける）
     *
     * @param list<array{0: string, 1: array<string, mixed>}> $where 条件（SQL と値）
     * @return list<array<string, mixed>>
     */
    public function search(array $where): array
    {
        $sql = 'SELECT * FROM (' . $this->sql(self::D . 'memo_Search') . ') AS Q';
        $p = [];
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', array_column($where, 0));
            foreach ($where as $w) {
                $p += $w[1];
            }
        }

        return $this->select($sql . ' ORDER BY Q.対象日, Q.施設, Q.部屋, Q.時間帯', $p);
    }

    /** @return array<string, mixed>|null */
    public function read(int $taiymd, string $tkbn, string $sisecd, string $heyacd): ?array
    {
        return $this->selectOne($this->sql(self::D . 'memo_Read'), ['taiymd' => $taiymd, 'tkbn' => $tkbn, 'sisecd' => $sisecd, 'heyacd' => $heyacd]);
    }

    /**
     * 一括で直す行（現行 f_memo_1K_Read：同じ更新日時・更新担当の行＋No.7 の条件＋連続の範囲）
     *
     * @param list<array{0: string, 1: array<string, mixed>}> $where
     * @return list<array<string, mixed>>
     */
    public function bulk(int $updtim, string $updcd, array $where): array
    {
        $sql = 'SELECT * FROM f_memo WHERE updtim = :m_updtim AND updcd = :m_updcd';
        $p = ['m_updtim' => $updtim, 'm_updcd' => $updcd];
        foreach ($where as $w) {
            $sql .= ' AND ' . $w[0];
            $p += $w[1];
        }

        return $this->select($sql, $p);
    }

    /** @return array{sisenm: string, heyanm: string} */
    public function header(string $sisecd, string $heyacd): array
    {
        $r = $this->selectOne($this->sql(self::D . 'header_Read'), ['sisecd' => $sisecd, 'sisecd2' => $sisecd, 'heyacd' => $heyacd]);

        return ['sisenm' => (string) ($r['sisenm'] ?? ''), 'heyanm' => (string) ($r['heyanm'] ?? '')];
    }

    public function moyonm(int $ynendo, int $yrenbn): string
    {
        return (string) ($this->selectOne($this->sql(self::D . 'kyotu_Moyonm'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn])['moyonm'] ?? '');
    }

    /** @return list<string> 分けた部屋（無ければ null） */
    public function bunkatu(string $sisecd, string $heyacd): ?array
    {
        $r = $this->selectOne($this->sql(self::D . 'bunkatu_Read'), ['sisecd' => $sisecd, 'heyacd' => $heyacd]);
        if ($r === null) {
            return null;
        }
        $out = [];
        for ($i = 1; $i <= 30; $i++) {
            $out[] = (string) ($r[sprintf('buncd%02d', $i)] ?? '');
        }

        return $out;
    }

    /** @param array<string, mixed> $m f_memo の 1 行 */
    public function insert(array $m): void
    {
        $this->execute(DbException::INSERT, $this->sql(self::D . 'memo_Insert'), self::only($m, self::COLS));
    }

    /** @param array<string, mixed> $m */
    public function update(array $m): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'memo_Update'), self::only($m, self::COLS));
    }

    public function delete(int $taiymd, string $tkbn, string $sisecd, string $heyacd): void
    {
        $this->execute(DbException::DELETE, $this->sql(self::D . 'memo_Delete'), ['taiymd' => $taiymd, 'tkbn' => $tkbn, 'sisecd' => $sisecd, 'heyacd' => $heyacd]);
    }

    /** @param array<string, mixed> $m f_memorireki の 1 行 */
    public function rirekiInsert(array $m): void
    {
        $cols = ['taiymd', 'tkbn', 'sisecd', 'heyacd', 'chgymdhms', 'tantcd1', 'memo1', 'cmflg', 'inptim', 'inpcd', 'updtim', 'updcd',
            'inpcd1', 'memosyu1', 'inpcd2', 'memosyu2', 'tantcd2', 'memo2', 'inpcd3', 'memosyu3', 'tantcd3', 'memo3'];
        $this->execute(DbException::INSERT, $this->sql(self::D . 'memorireki_Insert'), self::only($m, $cols));
    }

    /**
     * 1 件分の書き込みを 1 つのトランザクションで（現行は 1 つずつ別の接続。途中で失敗した行は「書き込めませんでした」に出す）
     */
    public function tx(callable $fn): mixed
    {
        return $this->transaction(DbException::UPDATE, $fn);
    }

    /**
     * @param array<string, mixed> $m
     * @param list<string> $cols
     * @return array<string, mixed>
     */
    private static function only(array $m, array $cols): array
    {
        $o = [];
        foreach ($cols as $c) {
            $o[$c] = $m[$c] ?? null;
        }

        return $o;
    }
}
