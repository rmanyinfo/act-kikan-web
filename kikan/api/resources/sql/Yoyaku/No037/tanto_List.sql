-- 担当者のコンボ（現行 m_code_TantoComboInit。並びは担当者コード）
-- 2026-12-04 古屋さん依頼「サポート：No.37 サポートサービス発注」
SELECT m_code.cd AS 担当者コード, m_code.nihong AS 担当者名 FROM m_code WHERE m_code.cdsyu = 'OPECD' AND m_code.nihong NOT LIKE '*%' ORDER BY 担当者コード
