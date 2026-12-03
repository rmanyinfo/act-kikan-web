-- maeuke_kanpu_EX（請求番号の還付金（その日の最後の入金）。@KANPNO・@NYMD）。現行 Act.Kakutei.ZandakaCheck の SQL リソースをそのまま写したもの（'@名前' はバインドにした）。2026-12-04 古屋さん依頼「お金：No.50 残高チェック表」
SELECT 
Trim(to_char(snendo,'00')) || Trim(to_char(srenbn, '00000')) || '-' || Trim(to_char(seieda, '00')) as 請求番号,ABS(gokkin) as 還付金
FROM f_nyukin
 WHERE Trim(to_char(f_nyukin.snendo,'00')) || Trim(to_char(f_nyukin.srenbn, '00000')) || '-' || Trim(to_char(f_nyukin.seieda,'00')) = :kanpno AND f_nyukin.nyuymd = :nymd AND gokkin < 0 AND
       f_nyukin.nrenbn = ( select s1.MMax from 
                                       (SELECT s7.snendo,s7.srenbn, s7.seieda , MAX(s7.nrenbn) as MMAX 
                                          FROM f_nyukin as s7
                                         WHERE Trim(to_char(s7.snendo,'00')) || Trim(to_char(s7.srenbn, '00000')) || '-' || Trim(to_char(s7.seieda,'00')) = :kanpno_2
                                           group by snendo,srenbn,seieda
                                         ) as s1)