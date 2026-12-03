-- コードの一覧（現行 m_codeDAO.GetCodeListA → m_code_GetCodeListA.sql：* で始まる名前だけ）
-- 2026-12-03 古屋さん依頼「予約の残り No.6・7 台帳メモ」
SELECT cd, nihong FROM m_code WHERE cdsyu = :cdsyu AND cd <> '' AND nihong LIKE '*%' ORDER BY cdsyu, cd
