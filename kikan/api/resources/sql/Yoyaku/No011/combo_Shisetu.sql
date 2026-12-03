-- 使用施設のコンボ（現行 Read_Shisetu：貸出しする部屋（kaskbn = 0）のある施設。名前は m_shisetu.sisenm の前後の空白を除く）
-- 2026-12-03 古屋さん依頼「施設予約（No.8）区切り2（予約詳細 No.11 の表示）」
SELECT m_shisetu.sisecd, trim(m_shisetu.sisenm) AS sisenm
FROM m_shisetu
LEFT JOIN m_heya ON m_heya.sisecd = m_shisetu.sisecd
WHERE m_heya.kaskbn = 0
GROUP BY m_shisetu.sisecd, m_shisetu.sisenm
ORDER BY m_shisetu.sisecd
