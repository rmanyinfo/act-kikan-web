-- f_nyukin_ReadNikkeiBessi2（その他使用料集計詳細）。現行 Act.Kakutei.NyukinNikkeiCheck の SQL リソースをそのまま写したもの。2026-12-04 古屋さん依頼「お金：No.48 入金日計表チェック」
SELECT  
  f_sonotashiyoryo.basyo AS 収入場所, 
  f_sonotashiyoryo.bihsyb AS 備品種別, 
  m_code.nihong AS 備品種別名称,
  sum(f_sonotashiyoryo.suryo) AS 数量,
  f_sonotashiyoryo.tani AS 単位,
  f_sonotashiyoryo.tanka AS 単価,
  sum(f_sonotashiyoryo.siryo) AS 使用料,
  overlay(overlay(Trim(to_char(f_sonotashiyoryo.kakymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 確定処理日
FROM 
  f_sonotashiyoryo
LEFT JOIN
  m_code ON f_sonotashiyoryo.bihsyb = m_code.cd
GROUP BY
  f_sonotashiyoryo.basyo, 
  f_sonotashiyoryo.bihsyb,
  m_code.nihong,
  f_sonotashiyoryo.tani,
  f_sonotashiyoryo.tanka,
  f_sonotashiyoryo.kakymd