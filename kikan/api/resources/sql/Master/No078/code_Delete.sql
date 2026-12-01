-- コードの削除
-- 元：現行 codeMst frmMain.vb btnDelete_Click（clsDbs.deleteData）
-- 2026-12-01 古屋さん依頼「見本画面（マスタメンテ1画面）」
DELETE FROM m_code WHERE cdsyu = :cdsyu AND cd = :cd
