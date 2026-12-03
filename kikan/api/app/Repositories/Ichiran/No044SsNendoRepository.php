<?php

declare(strict_types=1);

namespace App\Repositories\Ichiran;

use App\Repositories\Common\BaseRepository;

/**
 * No.44 年度別実績一覧（現行 基幹システム/Act.SS.Nendosyukei の frmSSnendosyukei「サポートサービス月別集計」）の SQL
 *
 * 現行はコードの中に SQL を書いている（日付・コードは文字に埋め込み）。Web版はバインドにする。
 * 2026-12-04 古屋さん依頼「サポート：No.44 年度別実績一覧」
 */
class No044SsNendoRepository extends BaseRepository
{
    /**
     * 現行 cmbTsymdSet：提供年（tsymd ÷ 10000）ごとの件数（並びの指定は現行どおり無し）
     *
     * @return list<array<string, mixed>>
     */
    public function years(): array
    {
        return $this->select('SELECT year, count(*) as cnt FROM (SELECT (tsymd / 10000) AS year FROM f_supports WHERE torflg = 0 ORDER BY year) AS tmp GROUP BY year');
    }

    /**
     * 現行 siseMasterRead・sisenmGet（施設名。同じコードが何行もあるときは最初の行）
     *
     * @return list<array<string, mixed>>
     */
    public function shisetu(): array
    {
        return $this->select('SELECT sisecd, sisenm FROM m_shisetu ORDER BY sisecd');
    }

    /**
     * 現行 dataRead（1 か月分）。業種コードは現行 gyocdGet（顧客ごとに読む）を副問合せにしたもの
     *
     * @return list<array<string, mixed>>
     */
    public function month(int $sd, int $ed, bool $kakutei): array
    {
        $sql = 'SELECT f_supports.tsymd, f_supports.rhsiscd, f_supports.servgk, f_supports.tesugk, f_supports.hacyuno, f_supports.kokcd, '
            . '(SELECT k.gyocd FROM m_kokyaku k WHERE k.kokcd = f_supports.kokcd LIMIT 1) AS gyocd '
            . 'FROM f_supports '
            . 'INNER JOIN f_yoyakukyotu ON f_supports.ynendo = f_yoyakukyotu.ynendo AND f_supports.yrenbn = f_yoyakukyotu.yrenbn '
            . "WHERE f_yoyakukyotu.dankai <> 'M' AND f_yoyakukyotu.endymd BETWEEN :sd AND :ed AND "
            . ($kakutei ? 'f_yoyakukyotu.kakflg = 2 AND ' : '')
            . 'f_supports.torflg = 0 '
            . 'ORDER BY f_supports.tkigyo, f_supports.tsymd, f_supports.tstime, f_supports.hacyuno, f_supports.cdsvn, f_supports.rhsiscd';

        return $this->select($sql, ['sd' => $sd, 'ed' => $ed]);
    }
}
