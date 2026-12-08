-- 種別のコンボ（No.7 照会：現行 Read_Syubetu.sql）
-- 2026-12-03 古屋さん依頼「予約の残り No.6・7 台帳メモ」
SELECT cd AS 種別CD, nihong AS 種別名 FROM m_code WHERE cdsyu = 'MEMO' ORDER BY cd
