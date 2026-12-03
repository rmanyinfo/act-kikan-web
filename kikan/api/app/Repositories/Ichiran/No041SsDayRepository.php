<?php

declare(strict_types=1);

namespace App\Repositories\Ichiran;

use App\Repositories\Common\BaseRepository;

/**
 * No.41 日別サービス提供一覧（現行 基幹システム/Act.SS.Day の FormStart「日別サービス提供一覧」）の SQL
 *
 * 現行はリソース join_f_yoyasapo.sql（SELECT *）に、画面で作った条件（日付・施設コードは文字に埋め込み）を付けて読み、
 * 行ごとに f_yoyakukyotu を読み直して催事名・団体名・担当者コードを取る。
 * Web版は使う列だけを 1 回で読み（同じ名前の列は現行の DataTable と同じく先の f_supports の値）、値はバインドにする。
 * 2026-12-04 古屋さん依頼「サポート：No.41 日別サービス提供一覧」
 */
class No041SsDayRepository extends BaseRepository
{
    /**
     * 現行 cmbInit（リソース m_code_ShisetuComboInit.sql。並びは施設コード）
     *
     * @return list<array<string, mixed>>
     */
    public function shisetuCombo(): array
    {
        return $this->select('SELECT m_shisetu.sisecd AS 施設コード, m_shisetu.sisenm AS 施設名 FROM m_shisetu LEFT JOIN m_heya ON m_heya.sisecd = m_shisetu.sisecd '
            . 'WHERE m_heya.kaskbn = 0 GROUP BY m_shisetu.sisecd, m_shisetu.sisenm ORDER BY 施設コード');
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
     * 現行 read_supports の SQL ＋ read_m_yoyauku_nm（催事名・団体名・第一担当者は f_yoyakukyotu の値）
     *
     * @param  string|null  $sisecd  提供施設コード（null はすべて）
     * @return list<array<string, mixed>>
     */
    public function supports(int $ymd, ?string $sisecd): array
    {
        $params = ['d1' => $ymd, 'd2' => $ymd];
        $where = 'WHERE ';
        if ($sisecd !== null) {
            $where .= 'f_supports.hsiscd = :sisecd AND ';
            $params['sisecd'] = $sisecd;
        }
        $sql = 'SELECT f_supports.torflg, f_supports.hacyuno, f_supports.hacymd, f_supports.ynendo, f_supports.yrenbn, f_supports.tsymd, f_supports.tstime, '
            . 'f_supports.kstime, f_supports.ketime, f_supports.renkj, f_supports.cdsbt, f_supports.cdsvn, f_supports.tkigyo, f_supports.hsiscd, f_supports.hheycd, '
            . 'f_supports.tanka, f_supports.suryo, f_supports.biko, f_yoyakukyotu.moyonm AS y_moyonm, f_yoyakukyotu.kokkj AS y_kokkj, f_yoyakukyotu.tantcd1 AS y_tantcd1 '
            . 'FROM public.f_supports INNER JOIN public.f_yoyakukyotu ON f_supports.ynendo = f_yoyakukyotu.ynendo AND f_supports.yrenbn = f_yoyakukyotu.yrenbn '
            . $where
            . "(f_supports.tsymd = :d1 OR f_supports.kstime = :d2) AND f_yoyakukyotu.dankai <> 'M' "
            . 'ORDER BY f_supports.tstime, f_supports.ketime, f_supports.tkigyo, f_supports.hsiscd, f_supports.hheycd, f_supports.hacyuno, f_supports.cdsvn';

        return $this->select($sql, $params);
    }
}
