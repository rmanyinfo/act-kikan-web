-- 他部屋規制の一覧（現行 Resources/f_yoyakujyokyo_ReadKiseiList.sql）
--   この予約詳細（予約番号・枝番）が規制の元になっている予約状況を、A・P・N（c_）と音規制の A・P・N（o_）の6つに分けて並べる。
--   現行の CASE WHEN（WHERE と同じ条件）はいつも成り立つので、値をそのまま出す。
--   並びの指定は無い（現行どおり UNION ALL の順。ord は6つのどれかの印で、並べ替えには使わない）。
-- 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）他部屋規制」
SELECT 1 AS ord, j.taiymd AS ymd, 'A' AS h1, '' AS h2, m_shisetu.sisenm, m_heya.heyanm, m.nihong AS kiseinm,
  j.kisei1 AS kisei, j.kbiko1 AS biko, j.sisecd, j.heyacd
FROM f_yoyakujyokyo j
LEFT JOIN m_heya ON j.sisecd = m_heya.sisecd AND j.heyacd = m_heya.heyacd
LEFT JOIN m_shisetu ON j.sisecd = m_shisetu.sisecd
LEFT JOIN m_code m ON j.kisei1 = m.cd AND m.cdsyu = 'KISEI'
WHERE j.c_yoyano1 = :y1 AND j.c_yoyeda1 = :e1

UNION ALL

SELECT 2 AS ord, j.taiymd AS ymd, 'P' AS h1, '' AS h2, m_shisetu.sisenm, m_heya.heyanm, m.nihong AS kiseinm,
  j.kisei2 AS kisei, j.kbiko2 AS biko, j.sisecd, j.heyacd
FROM f_yoyakujyokyo j
LEFT JOIN m_heya ON j.sisecd = m_heya.sisecd AND j.heyacd = m_heya.heyacd
LEFT JOIN m_shisetu ON j.sisecd = m_shisetu.sisecd
LEFT JOIN m_code m ON j.kisei2 = m.cd AND m.cdsyu = 'KISEI'
WHERE j.c_yoyano2 = :y2 AND j.c_yoyeda2 = :e2

UNION ALL

SELECT 3 AS ord, j.taiymd AS ymd, 'N' AS h1, '' AS h2, m_shisetu.sisenm, m_heya.heyanm, m.nihong AS kiseinm,
  j.kisei3 AS kisei, j.kbiko3 AS biko, j.sisecd, j.heyacd
FROM f_yoyakujyokyo j
LEFT JOIN m_heya ON j.sisecd = m_heya.sisecd AND j.heyacd = m_heya.heyacd
LEFT JOIN m_shisetu ON j.sisecd = m_shisetu.sisecd
LEFT JOIN m_code m ON j.kisei3 = m.cd AND m.cdsyu = 'KISEI'
WHERE j.c_yoyano3 = :y3 AND j.c_yoyeda3 = :e3

UNION ALL

SELECT 4 AS ord, j.taiymd AS ymd, 'A' AS h1, '' AS h2, m_shisetu.sisenm, m_heya.heyanm, m.nihong AS kiseinm,
  j.o_kisei1 AS kisei, j.o_kbiko1 AS biko, j.sisecd, j.heyacd
FROM f_yoyakujyokyo j
LEFT JOIN m_heya ON j.sisecd = m_heya.sisecd AND j.heyacd = m_heya.heyacd
LEFT JOIN m_shisetu ON j.sisecd = m_shisetu.sisecd
LEFT JOIN m_code m ON j.o_kisei1 = m.cd AND m.cdsyu = 'KISEI'
WHERE j.o_c_yoyano1 = :y4 AND j.o_c_yoyeda1 = :e4

UNION ALL

SELECT 5 AS ord, j.taiymd AS ymd, 'P' AS h1, '' AS h2, m_shisetu.sisenm, m_heya.heyanm, m.nihong AS kiseinm,
  j.o_kisei2 AS kisei, j.o_kbiko2 AS biko, j.sisecd, j.heyacd
FROM f_yoyakujyokyo j
LEFT JOIN m_heya ON j.sisecd = m_heya.sisecd AND j.heyacd = m_heya.heyacd
LEFT JOIN m_shisetu ON j.sisecd = m_shisetu.sisecd
LEFT JOIN m_code m ON j.o_kisei2 = m.cd AND m.cdsyu = 'KISEI'
WHERE j.o_c_yoyano2 = :y5 AND j.o_c_yoyeda2 = :e5

UNION ALL

SELECT 6 AS ord, j.taiymd AS ymd, 'N' AS h1, '' AS h2, m_shisetu.sisenm, m_heya.heyanm, m.nihong AS kiseinm,
  j.o_kisei3 AS kisei, j.o_kbiko3 AS biko, j.sisecd, j.heyacd
FROM f_yoyakujyokyo j
LEFT JOIN m_heya ON j.sisecd = m_heya.sisecd AND j.heyacd = m_heya.heyacd
LEFT JOIN m_shisetu ON j.sisecd = m_shisetu.sisecd
LEFT JOIN m_code m ON j.o_kisei3 = m.cd AND m.cdsyu = 'KISEI'
WHERE j.o_c_yoyano3 = :y6 AND j.o_c_yoyeda3 = :e6
