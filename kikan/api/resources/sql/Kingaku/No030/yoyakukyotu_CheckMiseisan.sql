-- f_yoyakukyotu_CheckMiseisan（精算請求がないデータの件数。現行のリソースをそのまま写した）。2026-12-04 古屋さん依頼「お金：No.30 収入確定」
SELECT 
  COUNT(*) AS 件数
FROM 
  f_yoyakukyotu
LEFT JOIN 
  (SELECT 
     s.snendo, 
     s.srenbn, 
     max(s.seieda) as maxeda
   FROM 
     f_seikyu AS s
   WHERE
     bunkbn = 0
   GROUP BY
     s.snendo,
     s.srenbn
   ) AS s2 ON s2.snendo = f_yoyakukyotu.ynendo AND
              s2.srenbn = f_yoyakukyotu.yrenbn
LEFT JOIN 
  f_seikyu ON f_seikyu.snendo = s2.snendo AND
              f_seikyu.srenbn = s2.srenbn AND
              f_seikyu.seieda = s2.maxeda
WHERE 
  COALESCE(f_seikyu.seisyu,'') != 'S' AND 
  f_yoyakukyotu.dankai != 'M' AND 
  f_yoyakukyotu.dankai != '9' AND 
  f_yoyakukyotu.dankai != 'H' AND 
  NOT (f_yoyakukyotu.gokeir = 0 AND f_yoyakukyotu.seiinf != 'S') AND
  NOT (f_yoyakukyotu.torflg = 2 AND f_yoyakukyotu.penar = 0) AND 
  f_yoyakukyotu.endymd = :endymd