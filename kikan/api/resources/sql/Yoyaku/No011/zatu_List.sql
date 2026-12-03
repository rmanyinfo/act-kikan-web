-- 雑収入の一覧（現行 f_bihinyoyaku_Read_Zatu：大分類 88。並びは大分類・中分類・小分類・規格・保管施設・保管部屋）
-- 2026-12-03 古屋さん依頼「施設予約（No.8）区切り2（予約詳細 No.11 の表示）」
SELECT m_heya.heyanm AS basyo, m_code.nihong AS zatunm,
  f_bihinyoyaku.tanka, f_bihinyoyaku.chozen, f_bihinyoyaku.gozen, f_bihinyoyaku.gogo, f_bihinyoyaku.yakan, f_bihinyoyaku.chogo,
  f_bihinyoyaku.gokei, f_bihinyoyaku.jitusu, f_bihinyoyaku.bihryo
FROM f_bihinyoyaku
LEFT JOIN m_code ON 'BIHSYB' = m_code.cdsyu AND (f_bihinyoyaku.daibun || f_bihinyoyaku.chubun || f_bihinyoyaku.syobun) = m_code.cd
LEFT JOIN m_heya ON f_bihinyoyaku.hsiscd = m_heya.sisecd AND f_bihinyoyaku.hheycd = m_heya.heyacd
WHERE f_bihinyoyaku.daibun = '88'
  AND f_bihinyoyaku.ynendo = :ynendo AND f_bihinyoyaku.yrenbn = :yrenbn AND f_bihinyoyaku.yoyeda = :yoyeda
ORDER BY f_bihinyoyaku.daibun, f_bihinyoyaku.chubun, f_bihinyoyaku.syobun, f_bihinyoyaku.kikacd, f_bihinyoyaku.hsiscd, f_bihinyoyaku.hheycd
