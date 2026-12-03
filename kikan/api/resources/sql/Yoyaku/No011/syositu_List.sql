-- 諸室予約の一覧（現行 f_syoshituyoyaku_Read。並びは部屋コード）
-- 2026-12-03 古屋さん依頼「施設予約（No.8）区切り2（予約詳細 No.11 の表示）」
SELECT m_heya.heyanm, f_syoshituyoyaku.statim, f_syoshituyoyaku.endtim, f_syoshituyoyaku.siyour, f_syoshituyoyaku.gaisen,
  f_syoshituyoyaku.syohey
FROM f_syoshituyoyaku
LEFT JOIN m_heya ON f_syoshituyoyaku.syosis = m_heya.sisecd AND f_syoshituyoyaku.syohey = m_heya.heyacd
WHERE f_syoshituyoyaku.ynendo = :ynendo AND f_syoshituyoyaku.yrenbn = :yrenbn AND f_syoshituyoyaku.yoyeda = :yoyeda
ORDER BY f_syoshituyoyaku.syohey
