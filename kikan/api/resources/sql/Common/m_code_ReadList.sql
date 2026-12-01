-- コードマスタ（m_code）をコード種別ごとに読む
-- 元：現行 Act.DBAccess m_codeDAO（SELECT * FROM m_code WHERE cdsyu = @cdsyu）。並びはコード順
-- pass 列（オペレーターのパスワード）は画面に返さないので、読まない
-- 2026-12-01 古屋さん依頼（共通部品①：コード・施設・部屋マスタの読込）
SELECT
    cdsyu,
    cd,
    cdsynm,
    nihong,
    eisukn,
    suuji,
    rewymd,
    entymd
FROM
    m_code
WHERE
    cdsyu = :cdsyu
ORDER BY
    cd
