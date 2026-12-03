-- 担当者のコンボ（現行 m_codeDAO.GetCodeList2(OPECD) → m_code_GetCodeList.sql）
-- 2026-12-03 古屋さん依頼「予約の残り No.19・20 キャンセル待ち」
SELECT cd, nihong FROM m_code WHERE cdsyu = 'OPECD' AND cd <> '' AND nihong not LIKE '*%' ORDER BY cdsyu, cd
