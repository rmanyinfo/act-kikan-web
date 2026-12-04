-- 予約状況（現行 f_yoyakujyokyo_Read.sql：1 部屋の 7 日分）
-- 2026-12-04 古屋さん依頼「台帳も作って」（No.5 予約台帳 区切り1）
SELECT * FROM f_yoyakujyokyo
WHERE (taiymd >= :staiymd AND taiymd <= :etaiymd) AND sisecd = :sisecd AND heyacd = :heyacd
ORDER BY sisecd, heyacd, taiymd
