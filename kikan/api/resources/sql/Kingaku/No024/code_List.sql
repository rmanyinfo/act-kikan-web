-- コードの一覧（現行 m_codeDAO.GetCodeList2：入金口座 NYUKOZ）
-- 2026-12-03 古屋さん依頼「お金：No.24 その他使用料」
SELECT cd, nihong FROM m_code WHERE cdsyu = :cdsyu ORDER BY cd
