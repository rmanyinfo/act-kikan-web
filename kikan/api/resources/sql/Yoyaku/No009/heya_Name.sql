-- No.9 サポートサービス入力：部屋名（現行 kensakuShisetu）
-- 2026-12-03 古屋さん依頼「予約の残り No.9 サポートサービス入力」
SELECT heyanm FROM m_heya WHERE sisecd = :sisecd AND heyacd = :heyacd LIMIT 1
