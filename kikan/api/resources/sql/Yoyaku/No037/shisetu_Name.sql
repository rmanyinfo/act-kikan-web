-- 提供施設の名前（現行 m_shisetu_Name）
-- 2026-12-04 古屋さん依頼「サポート：No.37 サポートサービス発注」
SELECT sisenm FROM m_shisetu WHERE sisecd = :sisecd LIMIT 1
