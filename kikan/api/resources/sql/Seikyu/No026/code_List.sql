-- コードの一覧（現行 m_codeDAO.GetCodeList2：担当者 OPECD）
-- 2026-12-04 古屋さん依頼「お金：No.25・26 検索」
SELECT cd, nihong FROM m_code WHERE cdsyu = :cdsyu ORDER BY cd
