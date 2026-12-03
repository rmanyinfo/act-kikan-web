-- 担当者の一覧（現行 m_codeDAO.GetCodeList2：* で始まる名前は除く。pass は読まない）
-- 2026-12-04 古屋さん依頼「集計：No.59 レイアウト指示書」
SELECT cd, nihong FROM m_code WHERE cdsyu = 'OPECD' AND cd <> '' AND nihong not LIKE '*%' ORDER BY cdsyu, cd
