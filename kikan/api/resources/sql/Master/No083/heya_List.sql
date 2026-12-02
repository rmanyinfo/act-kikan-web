-- 部屋（現行 clsMaster.heyaMstRead）
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
SELECT heyacd, heyanm FROM m_heya WHERE sisecd = :sisecd ORDER BY heyacd
