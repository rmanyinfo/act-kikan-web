-- 現行リソース m_shisetu_select.sql をそのまま写した。2026-12-04 古屋さん依頼「一覧：No.32 予約状況一覧表」
SELECT m_shisetu.SISECD as コード, m_shisetu.SISENM as 施設名
FROM m_shisetu INNER JOIN m_heya ON m_shisetu.SISECD = m_heya.SISECD
WHERE m_heya.KASKBN=0
GROUP BY m_shisetu.SISECD, m_shisetu.SISENM
ORDER BY m_shisetu.SISECD;
