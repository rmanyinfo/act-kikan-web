-- 現行リソース m_shisetu_select.sql をそのまま写した（先頭に「指定無し」は画面で足す）。2026-12-04 古屋さん依頼「集計：No.57 備品別使用実績一覧表」
SELECT SISECD as コード, SISENM as 施設名 FROM 
(
SELECT m_shisetu.SISECD, m_shisetu.SISENM
FROM m_shisetu INNER JOIN m_heya ON m_shisetu.SISECD = m_heya.SISECD
WHERE m_heya.KASKBN=0
GROUP BY m_shisetu.SISECD, m_shisetu.SISENM
UNION ALL 
SELECT SISECD,SISENM
FROM m_shisetu
WHERE SISENM = 'その他'
) X
ORDER BY SISECD;
