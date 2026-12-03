-- No.9 サポートサービス入力：提供場所（現行 m_heya__Read_heyacd_heyanm：提供区分 0 の部屋）
-- 2026-12-03 古屋さん依頼「予約の残り No.9 サポートサービス入力」
SELECT heyacd, heyanm FROM m_heya WHERE teikbn = 0 AND sisecd = :sisecd ORDER BY heyacd
