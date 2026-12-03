-- コンボの候補（現行 m_codeDAO.GetCodeList2：コードが空のもの・名前が「*」で始まるものを除く。並びはコード）
-- 2026-12-03 古屋さん依頼「施設予約（No.8）区切り2（予約詳細 No.11 の表示）」
SELECT cd, nihong FROM m_code WHERE cdsyu = :cdsyu AND cd <> '' AND nihong NOT LIKE '*%' ORDER BY cd
