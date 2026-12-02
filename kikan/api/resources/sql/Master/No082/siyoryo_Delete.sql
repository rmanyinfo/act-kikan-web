-- 使用料金の削除。現行 btnDelete_Click
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
DELETE FROM m_heyashiyoryo WHERE sisecd = :sisecd AND heyacd = :heyacd
