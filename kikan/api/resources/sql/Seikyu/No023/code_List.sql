-- コード一覧。現行 m_codeDAO.GetCodeList2（m_code_GetCodeList.sql）。pass は読まない
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り1（表示）」
SELECT cd, nihong, eisukn FROM m_code
WHERE cdsyu = :cdsyu AND cd <> '' AND nihong NOT LIKE '*%'
ORDER BY cdsyu, cd
