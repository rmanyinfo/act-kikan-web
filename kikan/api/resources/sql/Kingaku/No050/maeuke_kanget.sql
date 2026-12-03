-- maeuke_kanget（その日の還付。@KANYMD）。現行 Act.Kakutei.ZandakaCheck の SQL リソースをそのまま写したもの（'@名前' はバインドにした）。2026-12-04 古屋さん依頼「お金：No.50 残高チェック表」
SELECT DISTINCT 
Trim(to_char(f_seikyu.snendo,'00')) || Trim(to_char(f_seikyu.srenbn, '00000')) || '-' || Trim(to_char(f_seikyu.seieda, '00'))as 請求番号,
f_nyukin.nyuymd,
ABS(f_nyukin.gokkin) as 還付金
  FROM 
       f_seikyu
  LEFT JOIN f_nyukin ON
       f_nyukin.snendo  = f_seikyu.snendo AND
       f_nyukin.srenbn  = f_seikyu.srenbn AND
       f_nyukin.seieda  = f_seikyu.seieda
 WHERE f_seikyu.seikbn = '1' AND 
       f_nyukin.nyuymd = :kanymd AND f_nyukin.azukin = 0
 order by 請求番号 