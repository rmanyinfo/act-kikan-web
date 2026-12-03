-- 設備／備品予約の一覧（現行 f_bihinyoyaku_Read：大分類 88（雑収入）以外。並びは大分類・中分類・小分類・規格・保管施設・保管部屋）
-- 2026-12-03 古屋さん依頼「施設予約（No.8）区切り2（予約詳細 No.11 の表示）」
SELECT m_shisetu.sisenm AS basyo, m_code3.nihong AS bihkbnnm, m_code.nihong AS bihinm,
  f_bihinyoyaku.tanka, f_bihinyoyaku.chozen, f_bihinyoyaku.gozen, f_bihinyoyaku.gogo, f_bihinyoyaku.yakan, f_bihinyoyaku.chogo,
  f_bihinyoyaku.gokei, f_bihinyoyaku.jitusu, f_bihinyoyaku.bihryo
FROM f_bihinyoyaku
LEFT JOIN m_code ON 'BIHSYB' = m_code.cdsyu AND (f_bihinyoyaku.daibun || f_bihinyoyaku.chubun || f_bihinyoyaku.syobun) = m_code.cd
LEFT JOIN m_code AS m_code3 ON 'BIHKBN' = m_code3.cdsyu AND f_bihinyoyaku.bihkbn = cast(m_code3.cd as integer)
LEFT JOIN m_bihinkyotu ON f_bihinyoyaku.syosyb = m_bihinkyotu.syosyb AND f_bihinyoyaku.daibun = m_bihinkyotu.daibun
  AND f_bihinyoyaku.chubun = m_bihinkyotu.chubun AND f_bihinyoyaku.syobun = m_bihinkyotu.syobun AND f_bihinyoyaku.kikacd = m_bihinkyotu.kikacd
  AND f_bihinyoyaku.hsiscd = m_bihinkyotu.hsiscd AND f_bihinyoyaku.hheycd = m_bihinkyotu.hheycd
LEFT JOIN m_shisetu ON m_bihinkyotu.ssicd1 = m_shisetu.sisecd
WHERE f_bihinyoyaku.daibun != '88'
  AND f_bihinyoyaku.ynendo = :ynendo AND f_bihinyoyaku.yrenbn = :yrenbn AND f_bihinyoyaku.yoyeda = :yoyeda
ORDER BY f_bihinyoyaku.daibun, f_bihinyoyaku.chubun, f_bihinyoyaku.syobun, f_bihinyoyaku.kikacd, f_bihinyoyaku.hsiscd, f_bihinyoyaku.hheycd
