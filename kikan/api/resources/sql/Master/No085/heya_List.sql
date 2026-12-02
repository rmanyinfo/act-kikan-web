-- 部屋のコンボ（貸出の部屋）。現行 setShisetu（SELECT * FROM m_heya WHERE sisecd = … AND kaskbn = '0'）
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
SELECT sisecd, heyacd, heyanm FROM m_heya WHERE kaskbn = 0 ORDER BY sisecd, heyacd
