-- f_nyukin_ReadNikkeiBessi1（その他使用料日計表）。現行 Act.Kakutei.NyukinNikkeiCheck の SQL リソースをそのまま写したもの。2026-12-04 古屋さん依頼「お金：No.48 入金日計表チェック」
SELECT 
  f_sonotashiyoryo.basyo AS 収入場所, 
  f_sonotashiyoryo.kokcd AS 顧客コード,
  f_sonotashiyoryo.kokkj AS 顧客名称,
  sum(f_sonotashiyoryo.siryo) AS 合計,
  overlay(overlay(Trim(to_char(f_sonotashiyoryo.kakymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 確定処理日
FROM 
  f_sonotashiyoryo
LEFT JOIN
  m_kokyaku ON f_sonotashiyoryo.kokcd = m_kokyaku.kokcd
GROUP BY 
  f_sonotashiyoryo.basyo,
  f_sonotashiyoryo.kokcd,
  f_sonotashiyoryo.kokkj,
  f_sonotashiyoryo.kakymd