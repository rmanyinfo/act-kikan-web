<?php

declare(strict_types=1);

namespace App\Repositories\Yoyaku;

use App\Exceptions\DbException;
use App\Repositories\Common\BaseRepository;

/**
 * No.11 予約詳細の子画面（諸室・雑収入・設備備品・備品移動）の DB の読み書きのうち、
 * 予約詳細の更新（YoyakuSyosaiKoshinRepository）に無いもの。
 *
 * ・すべてバインドで渡す。書くものは呼ぶ側のトランザクション（tx）の中で使う。
 * 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）」
 */
class No011SubRepository extends BaseRepository
{
    private const D = 'Yoyaku/No011Sub/';

    /**
     * @template T
     * @param callable(): T $fn
     * @return T
     */
    public function tx(callable $fn): mixed
    {
        return $this->transaction(DbException::UPDATE, $fn);
    }

    // ---------------------------------------------------------------- 諸室（FormSubSyoshitu）

    /**
     * 諸室の選べる部屋（施設・所属主室ごと。並びは部屋コード）
     *
     * @return list<array<string, mixed>>
     */
    public function syoshituHeyaList(string $sisecd, string $syucd): array
    {
        return $this->select($this->sql(self::D . 'syoshitu_HeyaList'), ['sisecd' => $sisecd, 'syucd' => $syucd]);
    }

    /**
     * その日・施設の予約状況（現行 ReadYoyakuJyokyoList）
     *
     * @return list<array<string, mixed>>
     */
    public function jyokyoListBySise(int $taiymd, string $sisecd): array
    {
        return $this->select($this->sql(self::D . 'jyokyo_ListBySise'), ['taiymd' => $taiymd, 'sisecd' => $sisecd]);
    }

    // ---------------------------------------------------------------- 雑収入（FormSubZatu）

    /**
     * 雑収入の一覧（単価は使用日の適用日で選ぶ）
     *
     * @return list<array<string, mixed>>
     */
    public function zatuList(int $tekiymd): array
    {
        return $this->select($this->sql(self::D . 'zatu_List'), ['tekiymd' => $tekiymd]);
    }

    /**
     * 登録済みの雑収入（現行 ReadBihinYoyakuList の 2）
     *
     * @return list<array<string, mixed>>
     */
    public function zatuYoyakuList(int $ynendo, int $yrenbn, int $yoyeda): array
    {
        return $this->select($this->sql(self::D . 'bihin_ReadListZatu'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn, 'yoyeda' => $yoyeda]);
    }

    // ---------------------------------------------------------------- 設備備品（FormSubBihin）

    /**
     * 設備備品の一覧（単価は使用日の適用日で選ぶ。サポートサービス（備品区分 7）と雑収入は出さない）
     *
     * @return list<array<string, mixed>>
     */
    public function bihinList(int $tekiymd): array
    {
        return $this->select($this->sql(self::D . 'bihin_List'), ['tekiymd' => $tekiymd]);
    }

    /**
     * 登録済みの設備備品（現行 ReadBihinYoyakuList の 1）
     *
     * @return list<array<string, mixed>>
     */
    public function bihinYoyakuList(int $ynendo, int $yrenbn, int $yoyeda): array
    {
        return $this->select($this->sql(self::D . 'bihin_ReadListBihin'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn, 'yoyeda' => $yoyeda]);
    }

    /** 予約詳細の備品使用中（bihuse）を付ける・はずす */
    public function setBihuse(int $ynendo, int $yrenbn, int $yoyeda, int $bihuse): void
    {
        $this->execute(DbException::UPDATE, $this->sql(self::D . 'syosai_SetBihuse'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn, 'yoyeda' => $yoyeda, 'bihuse' => $bihuse]);
    }

    /** @param array<string, mixed> $r */
    public function syoshituInsert(array $r): void
    {
        $this->execute(DbException::INSERT, $this->sql(self::D . 'syoshitu_Insert'), [
            'ynendo' => $r['ynendo'], 'yrenbn' => $r['yrenbn'], 'yoyeda' => $r['yoyeda'], 'redno' => $r['redno'],
            'syosis' => $r['syosis'], 'syohey' => $r['syohey'], 'statim' => $r['statim'], 'endtim' => $r['endtim'],
            'gaisen' => $r['gaisen'], 'siyour' => $r['siyour'], 'rewymd' => $r['rewymd'], 'entymd' => $r['entymd'],
        ]);
    }
}
