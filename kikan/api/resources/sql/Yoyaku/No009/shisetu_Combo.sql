-- No.9 サポートサービス入力：提供施設・利用エリア（現行 m_code_ShisetuComboInit：貸出できる部屋がある施設）
-- 2026-12-03 古屋さん依頼「予約の残り No.9 サポートサービス入力」
SELECT m_shisetu.sisecd, m_shisetu.sisenm
  FROM m_shisetu LEFT JOIN m_heya ON m_heya.sisecd = m_shisetu.sisecd
 WHERE m_heya.kaskbn = 0
 GROUP BY m_shisetu.sisecd, m_shisetu.sisenm
 ORDER BY m_shisetu.sisecd
