-- 現行 Act.Yoyaku.YoyakuSyokai の Resources/m_code_ShisetuComboInit.sql のコピー（2026-12-03 古屋さん依頼「予約の残り No.12 予約照会」）
-- @名前 は No012YoyakuSyokaiRepository でバインド付きの条件に置き換える（現行は文字列で埋めていた）
SELECT 
  m_shisetu.sisecd AS 施設コード,
  m_shisetu.sisenm AS 施設名漢字
FROM 
  m_shisetu
LEFT JOIN
  m_heya ON m_heya.sisecd = m_shisetu.sisecd
WHERE
  m_heya.kaskbn = 0
GROUP BY
  m_shisetu.sisecd,
  m_shisetu.sisenm
