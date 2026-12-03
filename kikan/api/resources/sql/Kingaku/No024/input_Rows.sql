-- 内訳（現行 f_sonotashiyoryo_selectEntNo.sql）：雑収入の備品種別 88xx（貸出区分 1 を除く）ごとに、入金日の単価と、その登録通番の数量・使用料・通番
--   現行の「left join f_sonotashiyoryo ON snendo = 1」は使っていない（どの行とも結び付かない）ので外した。
-- 2026-12-03 古屋さん依頼「お金：No.24 その他使用料」
SELECT
  m_code1.cd AS cd,
  m_code1.nihong AS name,
  (select f_sonotashiyoryo.suryo FROM f_sonotashiyoryo WHERE f_sonotashiyoryo.entno = :entno and f_sonotashiyoryo.bihsyb = m_code1.cd) AS suryo,
  m_code2.nihong AS tani,
  CASE WHEN m_bihinkyotu.tekib2 <= :tekiymd THEN
    CASE WHEN m_bihinkyotu.tekib3 <= :tekiymd2 THEN
      CASE WHEN m_bihinkyotu.tekib4 <= :tekiymd3 THEN m_bihinkyotu.siyou4 ELSE m_bihinkyotu.siyou3 END
    ELSE m_bihinkyotu.siyou2 END
  ELSE m_bihinkyotu.siyou1 END AS tanka,
  (select f_sonotashiyoryo.siryo FROM f_sonotashiyoryo WHERE f_sonotashiyoryo.entno = :entno2 and f_sonotashiyoryo.bihsyb = m_code1.cd) AS siryo,
  (select f_sonotashiyoryo.id FROM f_sonotashiyoryo WHERE f_sonotashiyoryo.entno = :entno3 and f_sonotashiyoryo.bihsyb = m_code1.cd) AS id
FROM m_code AS m_code1
LEFT JOIN m_bihinkyotu ON m_bihinkyotu.daibun || m_bihinkyotu.chubun || m_bihinkyotu.syobun = m_code1.cd
LEFT JOIN m_code AS m_code2 ON m_code2.cdsyu = 'TANI' AND m_code2.cd = trim(to_char(m_bihinkyotu.tanicd, '00'))
WHERE m_code1.cdsyu = 'BIHSYB'
  AND substring(m_code1.cd, 1, 2) = '88'
  AND m_bihinkyotu.kaskbn <> 1
ORDER BY m_code1.cd
