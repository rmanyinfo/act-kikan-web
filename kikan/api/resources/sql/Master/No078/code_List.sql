-- コード種別ごとのコード一覧
-- 元：現行 codeMst frmMain.vb dgvListDataSet（cd, cdsynm, nihong, eisukn, suuji, pass, entymd, rewymd ... ORDER BY cd）
-- Web版では pass（パスワード）そのものは読まず、「設定されているか」だけを返す
-- 2026-12-01 古屋さん依頼「見本画面（マスタメンテ1画面）」
SELECT
    cd,
    cdsynm,
    nihong,
    eisukn,
    suuji,
    (COALESCE(pass, '') <> '') AS has_pass,
    entymd,
    rewymd
FROM
    m_code
WHERE
    cdsyu = :cdsyu
ORDER BY
    cd
