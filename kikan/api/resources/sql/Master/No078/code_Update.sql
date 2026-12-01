-- コードの更新（パスワードは変えない）
-- 元：現行 codeMst frmMain.vb btnUpdate_Click（最終更新日はシステム日付。2018.01.31[016]）
-- 2026-12-01 古屋さん依頼「見本画面（マスタメンテ1画面）」
UPDATE m_code SET
    cdsynm = :cdsynm,
    nihong = :nihong,
    eisukn = :eisukn,
    suuji  = :suuji,
    entymd = :entymd,
    rewymd = :rewymd
WHERE
    cdsyu = :cdsyu AND cd = :cd
