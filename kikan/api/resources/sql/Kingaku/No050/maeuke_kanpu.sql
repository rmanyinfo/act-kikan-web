-- maeuke_kanpu（請求番号の還付金。@KANPNO）。現行 Act.Kakutei.ZandakaCheck の SQL リソースをそのまま写したもの（'@名前' はバインドにした）。2026-12-04 古屋さん依頼「お金：No.50 残高チェック表」
SELECT 
Trim(to_char(snendo,'00')) || Trim(to_char(srenbn, '00000')) || '-' || Trim(to_char(seieda, '00')) as 請求番号, ABS(gokkin) as 還付金
FROM f_nyukin
 WHERE Trim(to_char(f_nyukin.snendo,'00')) || Trim(to_char(f_nyukin.srenbn, '00000')) || '-' || Trim(to_char(f_nyukin.seieda,'00')) = :kanpno