-- 分類・名称の新規登録（現行 frmBunrui.m_codeAddnew）
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
INSERT INTO m_code (cdsyu, cd, cdsynm, nihong, eisukn, pass, suuji, rewymd, entymd) VALUES (:cdsyu, :cd, :cdsynm, :nihong, :eisukn, '', 0, :rewymd, :entymd)
