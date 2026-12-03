<?php

declare(strict_types=1);

namespace App\Repositories\Ichiran;

use App\Repositories\Common\BaseRepository;

/**
 * No.43 サポートサービス実績集計（現行 基幹システム/Act.SS.SumStart の FormSSSum）の SQL
 *
 * 現行はリソース join_f_yoyasapo.sql（SELECT *）に、画面で作った条件（日付は文字に埋め込み）を付けて読み、
 * 顧客・施設などのマスタは全部読んで画面の中で探す。
 * Web版は使う列だけを読み（同じ名前の列は現行の DataTable と同じく先の f_supports の値）、値はバインドにする。
 * 2026-12-04 古屋さん依頼「サポート：No.43 サポートサービス実績集計」
 */
class No043SsSumRepository extends BaseRepository
{
    /** @return list<array<string, mixed>> 現行 m_codeDAO.GetCodeList2（cd と日本語名だけ。並びは cd） */
    public function codes(string $cdsyu): array
    {
        return $this->select("SELECT cd, nihong FROM m_code WHERE cdsyu = :cdsyu AND cd <> '' AND nihong NOT LIKE '*%' ORDER BY cdsyu, cd", ['cdsyu' => $cdsyu]);
    }

    /** @return list<array<string, mixed>> 現行 read_Master の datDaichu（大中分類を全部。並びは cd） */
    public function daichu(): array
    {
        return $this->select("SELECT cd, nihong FROM m_code WHERE cdsyu = 'DAICHU' ORDER BY cd");
    }

    /** @return list<array<string, mixed>> 現行 m_shisetuDAO.ReadShisetuList（施設コードと施設名だけ） */
    public function shisetu(): array
    {
        return $this->select('SELECT sisecd, sisenm FROM m_shisetu ORDER BY sisecd');
    }

    /**
     * 現行 read_Master の datBihinkyotu（備品の大分類 89〜90。提携企業・大・中・小分類の順）
     *
     * @return list<array<string, mixed>>
     */
    public function bihin(): array
    {
        return $this->select("SELECT daibun, chubun, syobun, tkigyo, tekib1, tekib2, tekib3, tekib4, siyou1, siyou2, siyou3, siyou4, kaskbn FROM m_bihinkyotu WHERE daibun BETWEEN '89' AND '90' ORDER BY tkigyo, daibun, chubun, syobun");
    }

    /**
     * 現行 read_Supports の SQL（提供期限日 または 利用終了日 で期間を選ぶ。段階 M を除く）
     *   顧客の業種コードは現行 read_Kokyaku（顧客マスタを全部読んで探す）の代わりに、顧客マスタをつないで読む
     *
     * @param  bool  $riyo  true は利用終了日（f_yoyakukyotu.endymd）、false は提供期限日（f_supports.tsymd）
     * @return list<array<string, mixed>>
     */
    public function supports(int $from, int $to, bool $riyo): array
    {
        $col = $riyo ? 'f_yoyakukyotu.endymd' : 'f_supports.tsymd';
        $sql = 'SELECT f_supports.kokcd, f_supports.cdmen, f_supports.cdsbt, f_supports.cdsvn, f_supports.tkigyo, f_supports.rhsiscd, f_supports.renkj, '
            . 'f_supports.tsymd, f_supports.tstime, f_supports.suryo, f_supports.servgk, f_supports.tesugk, f_supports.hacyuno, f_supports.torflg, f_supports.tanka, '
            . 'm_kokyaku.gyocd AS k_gyocd '
            . 'FROM public.f_supports INNER JOIN public.f_yoyakukyotu ON f_supports.ynendo = f_yoyakukyotu.ynendo AND f_supports.yrenbn = f_yoyakukyotu.yrenbn '
            . 'LEFT JOIN public.m_kokyaku ON m_kokyaku.kokcd = f_supports.kokcd '
            . "WHERE f_yoyakukyotu.dankai <> 'M' AND {$col} BETWEEN :d1 AND :d2 "
            . 'ORDER BY f_supports.tkigyo, f_supports.tsymd, f_supports.tstime, f_supports.hacyuno, f_supports.cdsvn';

        return $this->select($sql, ['d1' => $from, 'd2' => $to]);
    }
}
