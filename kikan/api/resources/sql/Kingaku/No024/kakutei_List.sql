-- 確定の一覧（現行 f_sonotashiyoryoK_select.sql）。条件（WHERE）と並び（使用日, 通番）は No024SonotaRepository::kakuteiList で足す
-- 2026-12-03 古屋さん依頼「お金：No.24 その他使用料」
SELECT
 f_sonotashiyoryo.kakflg,
 id, entno, COALESCE(snendo, 0) AS snendo, COALESCE(srenbn, 0) AS srenbn, COALESCE(seieda, 0) AS seieda,
 f_sonotashiyoryo.siyoub, basyo, kokcd, kokkj, bihsyb, m_code.nihong AS bihnm, suryo, tani, tanka,
 (case when f_sonotashiyoryo.siyoub = :sdate then '*' else '' end) AS zenjitu,
 siryo, f_sonotashiyoryo.rewymd, f_sonotashiyoryo.entymd, ryosyu, ryono, ryoeda, f_sonotashiyoryo.kakymd, zei
FROM f_sonotashiyoryo
LEFT JOIN m_code ON 'BIHSYB' = m_code.cdsyu AND f_sonotashiyoryo.bihsyb = m_code.cd
