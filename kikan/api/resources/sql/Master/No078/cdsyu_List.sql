-- コード種別の一覧（コード種別コンボ用）
-- 元：現行 codeMst frmMain.vb cmbCdsyuSet（SELECT cdsyu, cdsynm FROM m_code GROUP BY cdsyu, cdsynm ORDER BY cdsyu）
-- 2026-12-01 古屋さん依頼「見本画面（マスタメンテ1画面）」
SELECT cdsyu, cdsynm FROM m_code GROUP BY cdsyu, cdsynm ORDER BY cdsyu
