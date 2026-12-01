-- コードの新規登録
-- 元：現行 codeMst frmMain.vb btnAddNew_Click（clsDbs.addnewData で m_code に INSERT）
-- 2026-12-01 古屋さん依頼「見本画面（マスタメンテ1画面）」
INSERT INTO m_code (cdsyu, cd, cdsynm, nihong, eisukn, suuji, pass, entymd, rewymd)
VALUES (:cdsyu, :cd, :cdsynm, :nihong, :eisukn, :suuji, :pass, :entymd, :rewymd)
