-- 分割部屋設定の読込。現行 bunkatuheyaMstRead
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
SELECT * FROM m_bunkatuheya WHERE sisecd = :sisecd AND heyacd = :heyacd
