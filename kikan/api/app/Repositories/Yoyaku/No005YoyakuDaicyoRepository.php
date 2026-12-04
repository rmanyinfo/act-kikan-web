<?php

declare(strict_types=1);

namespace App\Repositories\Yoyaku;

use App\Repositories\Common\BaseRepository;

/**
 * No.5 予約台帳（現行 Act.Yoyaku.YoyakuDaicyo の frmMain）の DB 読み込み
 *
 * 現行の読み方（1 部屋ずつ 7 日分の予約状況 → 予約番号ごとに予約共通・担当者名、日・時間帯ごとにメモ）をそのまま移した。
 * 同じ予約・担当者を何度も読まないよう、1 回の表示の中では覚えておく。
 * 2026-12-04 古屋さん依頼「台帳も作って」（区切り1：表示）
 */
class No005YoyakuDaicyoRepository extends BaseRepository
{
    private const D = 'Yoyaku/No005/';

    /** @var array<string, array<string, mixed>|null> */
    private array $kyotu = [];

    /** @var array<string, string> */
    private array $opecd = [];

    /**
     * 台帳分類マスタ（現行 FuncM_DAICYOBUNRUI_Read：部屋名は表示する日で切り替える）
     *
     * @return list<array<string, mixed>>
     */
    public function bunrui(int $siyoub): array
    {
        return $this->select($this->sql(self::D . 'daicyobunrui_ReadList'), ['siyoub1' => $siyoub, 'siyoub2' => $siyoub, 'siyoub3' => $siyoub]);
    }

    /**
     * コードの一覧（DANKAI・RYUCD・KISEI・MEMO）
     *
     * @return list<array{cd: string, nihong: string, eisukn: string}>
     */
    public function codeList(string $cdsyu): array
    {
        return array_map(fn ($r) => ['cd' => (string) $r['cd'], 'nihong' => (string) ($r['nihong'] ?? ''), 'eisukn' => (string) ($r['eisukn'] ?? '')],
            $this->select($this->sql(self::D . 'code_List2'), ['cdsyu' => $cdsyu]));
    }

    /**
     * カレンダーマスタ（施設 99）
     *
     * @return list<array<string, mixed>>
     */
    public function calendar(int $sym, int $eym): array
    {
        return $this->select($this->sql(self::D . 'calendar_Read'), ['sym' => $sym, 'eym' => $eym]);
    }

    /**
     * 予約状況（1 部屋の期間）
     *
     * @return list<array<string, mixed>>
     */
    public function jyokyo(string $sisecd, string $heyacd, int $symd, int $eymd): array
    {
        return $this->select($this->sql(self::D . 'jyokyo_Read'), ['staiymd' => $symd, 'etaiymd' => $eymd, 'sisecd' => $sisecd, 'heyacd' => $heyacd]);
    }

    /** @return array<string, mixed>|null 予約共通（無ければ null） */
    public function kyotu(int $ynendo, int $yrenbn): ?array
    {
        $k = $ynendo . '-' . $yrenbn;
        if (! array_key_exists($k, $this->kyotu)) {
            $this->kyotu[$k] = $this->selectOne($this->sql(self::D . 'kyotu_Read'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn]);
        }

        return $this->kyotu[$k];
    }

    /** 担当者名（コードマスタ OPECD の名前。無ければ空） */
    public function tannm(string $cd): string
    {
        if (! array_key_exists($cd, $this->opecd)) {
            $r = $this->selectOne($this->sql(self::D . 'opecd_Name'), ['cd' => $cd]);
            $this->opecd[$cd] = $r === null ? '' : (string) ($r['nihong'] ?? '');
        }

        return $this->opecd[$cd];
    }

    /**
     * 台帳メモ（1 部屋の期間。キーは「日-時間帯」）。現行は 1 件ずつ f_memoDAO.ReadMemo で読んでいた
     *
     * @return array<string, array<string, mixed>>
     */
    public function memos(string $sisecd, string $heyacd, int $symd, int $eymd): array
    {
        $out = [];
        foreach ($this->select($this->sql(self::D . 'memo_Range'), ['staiymd' => $symd, 'etaiymd' => $eymd, 'sisecd' => $sisecd, 'heyacd' => $heyacd]) as $r) {
            $out[$r['taiymd'] . '-' . $r['tkbn']] = $r;
        }

        return $out;
    }
}
