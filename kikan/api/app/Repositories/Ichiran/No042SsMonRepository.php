<?php

declare(strict_types=1);

namespace App\Repositories\Ichiran;

use App\Repositories\Common\BaseRepository;

/**
 * No.42 提携企業別月間集計（現行 基幹システム/Act.SS.Mon の FormSSMon「サポートサービス提携企業別月間集計」）の SQL
 *
 * 現行はリソース join_f_yoyasapo.sql（SELECT *）に、画面で作った条件（日付は文字に埋め込み）を付けて読む。
 * Web版は使う列だけを読み、日付はバインドにする（同じ名前の列は、現行の DataTable と同じく先の f_supports の値）。
 * 2026-12-04 古屋さん依頼「サポート：No.42 提携企業別月間集計」
 */
class No042SsMonRepository extends BaseRepository
{
    /**
     * 現行 m_codeDAO.GetCodeList2（cd と日本語名だけ。並びは cd）
     *
     * @return list<array<string, mixed>>
     */
    public function codes(string $cdsyu): array
    {
        return $this->select("SELECT cd, nihong FROM m_code WHERE cdsyu = :cdsyu AND cd <> '' AND nihong NOT LIKE '*%' ORDER BY cdsyu, cd", ['cdsyu' => $cdsyu]);
    }

    /**
     * 現行 GetBihinkyotuList（リソース m_bkihinkyotu_List.sql。提携企業コードだけ）
     *
     * @return list<array<string, mixed>>
     */
    public function bihinTkigyo(): array
    {
        return $this->select("SELECT tkigyo FROM m_bihinkyotu WHERE daibun BETWEEN '89' AND '90' AND chubun BETWEEN '0' AND '99' AND syobun BETWEEN '0' AND '99' ORDER BY daibun, chubun, syobun");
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
     * 現行 read_support の SQL
     *
     * @param  bool  $tekikyo  true：提供日（f_supports.tsymd）、false：利用終了日（f_yoyakukyotu.endymd）
     * @param  int  $gyosyu  業種のコンボの位置（0 すべて・1 一般・2 財団）
     * @return list<array<string, mixed>>
     */
    public function supports(int $from, int $to, bool $tekikyo, int $gyosyu): array
    {
        $sql = 'SELECT f_supports.torflg, f_supports.cdsvn, f_supports.hsiscd, f_supports.hheycd, f_supports.tanka, f_supports.suryo, f_supports.servgk, '
            . 'f_supports.tkigyo, f_supports.hacyuno, f_supports.ynendo, f_supports.yrenbn, f_supports.tsymd, f_supports.hacymd, f_supports.tstime, '
            . 'f_supports.kokkj, f_supports.renkj, f_supports.tesugk, f_supports.biko, f_yoyakukyotu.endymd '
            . 'FROM public.f_supports INNER JOIN public.f_yoyakukyotu ON f_supports.ynendo = f_yoyakukyotu.ynendo AND f_supports.yrenbn = f_yoyakukyotu.yrenbn '
            . ($tekikyo ? 'WHERE f_supports.tsymd BETWEEN :from AND :to ' : 'WHERE f_yoyakukyotu.endymd BETWEEN :from AND :to ')
            . "AND f_yoyakukyotu.dankai <> 'M' "
            . match ($gyosyu) {
                1 => "AND substr(f_supports.kokcd, 1, 2) <> '12' ",
                2 => "AND substr(f_supports.kokcd, 1, 2) = '12' ",
                default => '',
            }
            . 'ORDER BY f_supports.tkigyo, f_supports.tsymd, f_supports.tstime, f_supports.hacyuno, f_supports.cdsvn';

        return $this->select($sql, ['from' => $from, 'to' => $to]);
    }
}
