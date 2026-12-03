<?php

declare(strict_types=1);

namespace App\Repositories\Ichiran;

use App\Repositories\Common\BaseRepository;

/**
 * No.39 サポートサービス検索（現行 基幹システム/Act.SS.KensakuStart の FormSSKensaku）の SQL
 *
 * 現行は画面で作った条件（値は文字に埋め込み）で予約を読み、予約 1 件ごとに f_supports を読み、
 * さらに 1 行ごとに f_yoyakukyotu を読み直して段階・催事名・顧客名・担当者コードを取る。
 * Web版は予約の条件を f_supports の条件の中に入れて 1 回で読み（並びは現行と同じ 予約番号・サポート番号）、値はバインドにする。
 * 2026-12-04 古屋さん依頼「サポート：No.39 サポートサービス検索」
 */
class No039SsKensakuRepository extends BaseRepository
{
    /** @return list<array<string, mixed>> 現行 CombTkigyoInit（リソース m_bihinkyotu_TkigyoDistinc。大分類 89〜90 の提携企業） */
    public function tkigyoCodes(): array
    {
        return $this->select("SELECT DISTINCT tkigyo FROM m_bihinkyotu WHERE '89' <= daibun AND daibun <= '90' AND '01' <= chubun AND chubun <= '99' "
            . "AND '01' <= syobun AND syobun <= '99' ORDER BY tkigyo");
    }

    /** @return list<array<string, mixed>> 現行 CombTantoInit（リソース m_code_TantoComboInit。並びは担当者コード） */
    public function tantoCombo(): array
    {
        return $this->select("SELECT m_code.cd AS 担当者コード, m_code.nihong AS 担当者名 FROM m_code WHERE m_code.cdsyu = 'OPECD' AND m_code.nihong NOT LIKE '*%' ORDER BY 担当者コード");
    }

    /** @return list<array<string, mixed>> 現行 combInit（リソース m_code_ShisetuComboInit。並びは施設コード） */
    public function shisetuCombo(): array
    {
        return $this->select('SELECT m_shisetu.sisecd AS 施設コード, m_shisetu.sisenm AS 施設名 FROM m_shisetu LEFT JOIN m_heya ON m_heya.sisecd = m_shisetu.sisecd '
            . 'WHERE m_heya.kaskbn = 0 GROUP BY m_shisetu.sisecd, m_shisetu.sisenm ORDER BY 施設コード');
    }

    /** @return list<array<string, mixed>> 現行 GyocdInit（業種。並びは現行と同じく cdsyu だけ） */
    public function gyoCombo(): array
    {
        return $this->select("SELECT cd, nihong FROM m_code WHERE cdsyu = 'GYOCD' ORDER BY cdsyu");
    }

    /**
     * 現行 MenuCmbInit（条件は現行の SQL のまま。AND と OR の結び付きで、ほかの種別の cd = '90' も読む。使うのは先頭の 2 行）
     *
     * @return list<array<string, mixed>>
     */
    public function menuRows(): array
    {
        return $this->select("SELECT cd, nihong FROM m_code WHERE cdsyu = 'DAIBUN' AND cd = '89' OR cd = '90' ORDER BY cd");
    }

    /** @return list<array<string, mixed>> 現行 cmbSyuInit2（大中分類 DAICHU の 大分類＋01〜99） */
    public function daichu(string $daibun): array
    {
        return $this->select("SELECT cd, nihong FROM m_code WHERE cdsyu = 'DAICHU' AND :lo <= cd AND cd <= :hi ORDER BY cd", ['lo' => $daibun . '01', 'hi' => $daibun . '99']);
    }

    /** @return list<array<string, mixed>> 現行 SetService2（備品種別 BIHSYB の 大中分類＋01〜99） */
    public function bihsyb(string $daichu): array
    {
        return $this->select("SELECT cd, nihong FROM m_code WHERE cdsyu = 'BIHSYB' AND :lo <= cd AND cd <= :hi ORDER BY cd", ['lo' => $daichu . '01', 'hi' => $daichu . '99']);
    }

    /**
     * 現行 SetShisetu（1：予約の部屋 m_code_HeyaComboInit・kaskbn = 0、2：提供場所 m_heya_SuppShisetu・teikbn = 0。並びは部屋コード）
     *
     * @return list<array<string, mixed>>
     */
    public function heyaCombo(string $sisecd, bool $teikyo): array
    {
        $col = $teikyo ? 'teikbn' : 'kaskbn';

        return $this->select("SELECT m_heya.heyacd AS 部屋コード, m_heya.heyanm AS 部屋名 FROM m_heya WHERE m_heya.{$col} = 0 AND m_heya.sisecd = :sisecd ORDER BY 部屋コード", ['sisecd' => $sisecd]);
    }

    /** @return list<array<string, mixed>> 現行 m_codeDAO.GetCodeList2（cd と日本語名だけ。並びは cd） */
    public function codes(string $cdsyu): array
    {
        return $this->select("SELECT cd, nihong FROM m_code WHERE cdsyu = :cdsyu AND cd <> '' AND nihong NOT LIKE '*%' ORDER BY cdsyu, cd", ['cdsyu' => $cdsyu]);
    }

    /** @return list<array<string, mixed>> 現行 m_heyaDAO.ReadHeyaList（施設・部屋コードと部屋名だけ） */
    public function heya(): array
    {
        return $this->select('SELECT sisecd, heyacd, heyanm FROM m_heya ORDER BY sisecd, heyacd');
    }

    /** @return list<array<string, mixed>> 現行 m_shisetuDAO.ReadShisetuList（施設コードと施設名だけ） */
    public function shisetu(): array
    {
        return $this->select('SELECT sisecd, sisenm FROM m_shisetu ORDER BY sisecd');
    }

    /**
     * 現行 Read_Yoyaku・Read_YoyaYoyasyo で読む予約の件数（0 件なら現行はサポートを読まない）
     *
     * @param  array<string, mixed>  $params
     */
    public function yoyakuCount(string $where, array $params, bool $syosai): int
    {
        return (int) ($this->select('SELECT count(*) AS n FROM (' . self::yoyakuKeys($where, $syosai) . ') AS q', $params)[0]['n'] ?? 0);
    }

    /**
     * 現行 selectSupp・selectSupp_hacyno ＋ select_Yoyaku・段階の読み直し
     *   ・予約の条件があるときは、その条件の予約のサポートだけ（現行は予約 1 件ずつ読む。並びは同じ）
     *   ・予約が無いサポートは y_ の列が null（現行は前の行の名前のまま）
     *
     * @param  string|null  $yoyakuWhere  予約の条件（null は予約で絞らない）
     * @param  array<string, mixed>  $params
     * @return list<array<string, mixed>>
     */
    public function supports(string $where, ?string $yoyakuWhere, bool $syosai, array $params, bool $hacyno): array
    {
        $cond = $where;
        if ($yoyakuWhere !== null) {
            $cond .= ($cond === '' ? ' WHERE ' : ' AND ') . '(s.ynendo, s.yrenbn) IN (' . self::yoyakuKeys($yoyakuWhere, $syosai) . ')';
        }
        $sql = 'SELECT s.ynendo, s.yrenbn, s.suppno, s.kokkj, s.renkj, s.tsymd, s.tstime, s.cdsvn, s.suryo, s.servgk, s.tesugk, s.tkigyo, s.hsiscd, s.hheycd, s.biko, '
            . 's.hacyuno, s.hacymd, s.hakymd, s.torflg, k.yrenbn AS y_found, k.dankai AS y_dankai, k.moyonm AS y_moyonm, k.kokkj AS y_kokkj, k.tantcd1 AS y_tantcd1 '
            . 'FROM public.f_supports AS s LEFT JOIN public.f_yoyakukyotu AS k ON k.ynendo = s.ynendo AND k.yrenbn = s.yrenbn'
            . $cond
            . ' ORDER BY s.ynendo, s.yrenbn, s.suppno' . ($hacyno ? ', s.hacyuno' : '');

        return $this->select($sql, $params);
    }

    /** 現行 moveForm：その予約の段階が M か（true：M、false：M でない・予約が無い） */
    public function isMitumori(int $ynendo, int $yrenbn): bool
    {
        return $this->select("SELECT dankai FROM f_yoyakukyotu WHERE ynendo = :y AND yrenbn = :r AND dankai = 'M'", ['y' => $ynendo, 'r' => $yrenbn]) !== [];
    }

    /** 予約の条件に合う予約番号（現行 Read_Yoyaku：f_yoyakukyotu だけ、Read_YoyaYoyasyo：f_yoyakusyosai とつなぐ） */
    private static function yoyakuKeys(string $where, bool $syosai): string
    {
        return $syosai
            ? 'SELECT DISTINCT f_yoyakukyotu.ynendo, f_yoyakukyotu.yrenbn FROM (f_yoyakukyotu INNER JOIN f_yoyakusyosai ON f_yoyakukyotu.ynendo = f_yoyakusyosai.ynendo '
                . 'AND f_yoyakukyotu.yrenbn = f_yoyakusyosai.yrenbn)' . $where
            : 'SELECT f_yoyakukyotu.ynendo, f_yoyakukyotu.yrenbn FROM f_yoyakukyotu' . $where;
    }
}
