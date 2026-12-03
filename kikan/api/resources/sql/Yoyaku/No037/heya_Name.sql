-- 提供場所の名前（現行 m_heya_Name）
-- 2026-12-04 古屋さん依頼「サポート：No.37 サポートサービス発注」
SELECT heyanm FROM m_heya WHERE sisecd = :sisecd AND heyacd = :heyacd LIMIT 1
