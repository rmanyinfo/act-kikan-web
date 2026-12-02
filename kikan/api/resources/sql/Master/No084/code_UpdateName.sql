-- 名称・名称カナの更新（現行 update_Mcode）
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
UPDATE m_code SET nihong = :nihong, eisukn = :eisukn WHERE cdsyu = 'BIHSYB' AND cd = :cd
