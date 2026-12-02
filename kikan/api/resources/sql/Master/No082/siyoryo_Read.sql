-- 使用料金マスタ（施設・部屋）。現行 syRknMstRead
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
SELECT * FROM m_heyashiyoryo WHERE sisecd = :sisecd AND heyacd = :heyacd
