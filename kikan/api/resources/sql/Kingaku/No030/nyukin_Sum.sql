-- f_nyukin_sum（サポートサービス預り金の合計。現行は末尾の印を WHERE に置き換えていた。値はバインド）。2026-12-04 古屋さん依頼「お金：No.30 収入確定」
SELECT 
  COALESCE(SUM(f_nyukin.sazukin),0)as nyukinZG 
FROM 
  f_nyukin
LEFT JOIN
  f_yoyakukyotu ON
  f_nyukin.snendo = f_yoyakukyotu.ynendo AND
  f_nyukin.srenbn = f_yoyakukyotu.yrenbn
WHERE trim(to_char(f_nyukin.snendo, '00'))||trim(to_char(f_nyukin.srenbn, '00000')) = :yoybn
