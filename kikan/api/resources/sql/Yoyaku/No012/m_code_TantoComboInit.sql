-- 現行 Act.Yoyaku.YoyakuSyokai の Resources/m_code_TantoComboInit.sql のコピー（2026-12-03 古屋さん依頼「予約の残り No.12 予約照会」）
-- @名前 は No012YoyakuSyokaiRepository でバインド付きの条件に置き換える（現行は文字列で埋めていた）
SELECT 
  m_code.cd AS 担当者コード ,
  m_code.nihong AS 担当者名漢字
FROM 
  m_code
WHERE
  m_code.cdsyu = 'OPECD' and  m_code.nihong not LIKE '*%' 
