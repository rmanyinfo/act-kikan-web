-- 分割した部屋の名前（現行 Resources\m_bunkatuheya_read.sql の LEFT JOIN m_heya の所）
-- 2026-12-04 古屋さん依頼「台帳も作って」（区切り3：新規予約の分割）
SELECT heyacd, heyanm FROM m_heya WHERE sisecd = :sisecd AND heyacd = :heyacd
