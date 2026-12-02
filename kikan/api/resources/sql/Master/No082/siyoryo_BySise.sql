-- 一覧表Excel の表示中施設全部。現行 syRknMstAllRead（list=2）
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
SELECT * FROM m_heyashiyoryo WHERE sisecd = :sisecd ORDER BY sisecd, heyacd
