-- コードの一覧（現行 m_codeDAO.GetCodeList2：* で始まる名前は除く。並びはコード順）
-- 2026-12-04 古屋さん依頼「台帳も作って」（No.5 予約台帳 区切り1）
SELECT cd, nihong, eisukn FROM m_code WHERE cdsyu = :cdsyu AND cd <> '' AND nihong not LIKE '*%' ORDER BY cdsyu, cd
