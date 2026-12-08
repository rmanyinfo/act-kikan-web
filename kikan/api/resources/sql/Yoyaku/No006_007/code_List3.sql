-- コードの一覧（現行 m_codeDAO.GetCodeList3 → m_code_GetCodeList0.sql：全部）
-- 2026-12-03 古屋さん依頼「予約の残り No.6・7 台帳メモ」
SELECT cd, nihong FROM m_code WHERE cdsyu = :cdsyu AND cd <> '' ORDER BY cdsyu, cd
