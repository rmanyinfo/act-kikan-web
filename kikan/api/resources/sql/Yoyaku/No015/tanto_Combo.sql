-- 担当者コンボ（現行 Resources/m_code_TantoComboInit.sql と同じ。pass は読まない）
-- 2026-12-02 古屋さん依頼「顧客（登録・照会）を作る」
SELECT m_code.cd AS 担当者コード, m_code.nihong AS 担当者名
FROM m_code
WHERE m_code.cdsyu = 'OPECD' AND m_code.nihong NOT LIKE '*%'
ORDER BY 担当者コード
