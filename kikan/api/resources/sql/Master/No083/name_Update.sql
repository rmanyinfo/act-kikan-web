-- 備品名称・カナの更新（現行 btnBupdate_Click）
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
UPDATE m_code SET nihong = :nihong, eisukn = :eisukn, rewymd = :rewymd WHERE cdsyu = 'BIHSYB' AND cd = :cd
