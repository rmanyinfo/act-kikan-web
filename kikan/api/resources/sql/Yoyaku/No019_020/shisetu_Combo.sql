-- 施設のコンボ（現行 Read_Shisetu.sql。名前は m_shisetuDAO.ReadShisetu の sisenm.Trim）
-- 2026-12-03 古屋さん依頼「予約の残り No.19・20 キャンセル待ち」
SELECT
  m_shisetu.sisecd AS 施設コード,
  trim(m_shisetu.sisenm) AS 施設名漢字
FROM
  m_shisetu
LEFT JOIN
  m_heya ON m_heya.sisecd = m_shisetu.sisecd
WHERE
  m_heya.kaskbn = 0
GROUP BY
  m_shisetu.sisecd,
  m_shisetu.sisenm
ORDER BY 施設コード
