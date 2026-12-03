-- 現行 Act.Zuizi.SyunyuKakuteiJoho のリソース f_seikyu_readnikkei（チェック出力）をそのまま写した。@KAKYMD は d（利用終了日）。2026-12-04 古屋さん依頼「お金：No.52 収入確定情報」
SELECT DISTINCT 
  ex1.状態 as 状態,
  ex1.顧客種別 as 顧客種別,
  ex1.顧客種別名称 as 顧客種別名称,
  ex1.予約番号 as 予約番号,
  ex1.請求種類 as 請求種類,
  ex1.顧客コード as 顧客コード,
  ex1.顧客名称 as 顧客名称,
  ex1.催物名 as 催物名,
  ex1.使用終了日 as 使用終了日,
  ex1.利益 as 利益,
  ex1.施設使用料 as 施設使用料,
  ex1.雑収入 as 雑収入,
  ex1.使用料合計 as 使用料合計,
  ex1.前受金 as 前受金,
  ex1.未収金 as 未収金,
  CASE WHEN ex1.請求種類 = 'S' 
       THEN COALESCE(ex1.施設基準料,0) - COALESCE(ex1.使用料合計C,0)
       ELSE COALESCE(ex1.使用料合計,0)
  END 施設基準料,
  CASE WHEN ex1.請求種類 = 'S' 
       THEN COALESCE(ex1.その他料金,0)
       ELSE 0
  END その他料金,
  ex1.確認書発行日 as 確認書発行日
FROM (
SELECT  
  CASE WHEN f_yoyakukyotu.kakflg = 0 THEN '未処理' 
       WHEN f_yoyakukyotu.kakflg = 1 THEN '処理中' 
       WHEN f_yoyakukyotu.kakflg = 2 THEN '確定済' 
       ELSE '確定取消' END 状態,
  CASE WHEN f_yoyakukyotu.gyocd != 12 THEN 0 
       ELSE 1 END 顧客種別,
  CASE WHEN f_yoyakukyotu.gyocd != 12 THEN '一般のみ' 
       ELSE '財団のみ' END 顧客種別名称,
  CASE WHEN f_nyukin.kakflg <= 1 THEN '*' || Trim(to_char(f_yoyakukyotu.ynendo, '00')) || Trim(to_char(f_yoyakukyotu.yrenbn, '00000')) 
           ELSE Trim(to_char(f_yoyakukyotu.ynendo, '00')) || Trim(to_char(f_yoyakukyotu.yrenbn, '00000')) END 予約番号,
  f_seikyu.seisyu AS 請求種類,
  f_yoyakukyotu.kokcd AS 顧客コード,
  CASE WHEN f_seikyu.seisyu = 'S' 
       THEN f_yoyakukyotu.kokkj 
       ELSE f_seikyu.seikj 
  END 顧客名称, 
  f_yoyakukyotu.moyonm AS 催物名,
  overlay(overlay(Trim(to_char(f_yoyakukyotu.endymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 使用終了日,
  CASE WHEN f_yoyakukyotu.rieflg = 0 THEN '公'
           ELSE '収' END 利益,
  CASE WHEN f_seikyu.seisyu = 'S' 
       THEN f_yoyakukyotu.gokeir - COALESCE(f_yoyakukyotu.ssryo ,0) - f_yoyakukyotu.zatur - COALESCE(S4.SUMgokeis ,0)
       ELSE COALESCE(S4.SUMgokeis ,0) 
  END 施設使用料,
  CASE WHEN f_seikyu.seisyu = 'S' 
       THEN f_yoyakukyotu.zatur 
       ELSE 0
  END 雑収入,
  CASE WHEN f_seikyu.seisyu = 'S' 
       THEN f_yoyakukyotu.gokeir - COALESCE(f_yoyakukyotu.ssryo ,0) - COALESCE(S4.SUMgokeis ,0) 
       ELSE COALESCE(S4.SUMgokeis ,0) 
  END 使用料合計,
  COALESCE(S4.SUMgokeis ,0) as 使用料合計C,
       CASE WHEN COALESCE(f_yoyakukyotu.gokeir - f_yoyakukyotu.ssryo,0) - COALESCE(前受金,0) >= 0
	        THEN COALESCE(前受金,0) 
	        ELSE COALESCE(f_yoyakukyotu.gokeir - f_yoyakukyotu.ssryo,0)
	   END as 前受金,
       
	   CASE WHEN COALESCE(f_yoyakukyotu.gokeir - f_yoyakukyotu.ssryo,0) - COALESCE(前受金,0) >= 0
	        THEN COALESCE(f_yoyakukyotu.gokeir - f_yoyakukyotu.ssryo,0) - COALESCE(前受金,0)
	        ELSE 0
	   END as 未収金,
  f_yoyakukyotu.skijyr - f_yoyakukyotu.warikin AS 施設基準料,
  f_yoyakukyotu.gokeir - ( f_yoyakukyotu.skijyr - f_yoyakukyotu.warikin ) - f_yoyakukyotu.zatur - COALESCE(f_yoyakukyotu.ssryo ,0) as その他料金,
  overlay(overlay(Trim(to_char(f_yoyakukyotu.kyokab, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 確認書発行日
   
FROM 
  f_yoyakukyotu
LEFT JOIN f_seikyu ON 
  f_yoyakukyotu.ynendo = f_seikyu.snendo AND
  f_yoyakukyotu.yrenbn = f_seikyu.srenbn

             LEFT JOIN ( SELECT snendo AS 予約年度, srenbn AS 予約連番, sum(maeuke) AS 前受金, sum(maeukec) AS 前受金C
                           FROM ( SELECT f_nyukin.snendo, 
                                         f_nyukin.srenbn, 
                                         CASE WHEN f_nyukin.kakymd <= f_yoyakukyotu.endymd or (f_nyukin.kakymd > f_yoyakukyotu.endymd and 0 > f_nyukin.gokkin and f_nyukin.seikbn <> 0) 
                                              THEN f_nyukin.gokkin - f_nyukin.sazukin
                                              ELSE 0 END maeuke, 
                                         CASE WHEN f_seikyu.seisyu = 'C' AND (f_nyukin.kakymd <= f_yoyakukyotu.endymd or (f_nyukin.kakymd > f_yoyakukyotu.endymd and 0 > f_nyukin.gokkin and f_nyukin.seikbn <> 0)) 
                                              THEN f_nyukin.gokkin - f_nyukin.sazukin
                                              ELSE 0 END maeukec 
                                    FROM f_nyukin 
                                         LEFT JOIN f_yoyakukyotu ON f_yoyakukyotu.ynendo = f_nyukin.snendo AND 
                                                                    f_yoyakukyotu.yrenbn = f_nyukin.srenbn 
                                         RIGHT JOIN f_seikyu ON f_seikyu.snendo = f_nyukin.snendo AND 
                                                               f_seikyu.srenbn = f_nyukin.srenbn AND 
                                                               f_seikyu.seieda = f_nyukin.seieda 
                                ) AS f_nyukin_huriwake GROUP BY snendo, srenbn 
                       ) AS f_nyukin_syukei ON f_nyukin_syukei.予約年度 = f_yoyakukyotu.ynendo AND 
                                               f_nyukin_syukei.予約連番 = f_yoyakukyotu.yrenbn 
LEFT JOIN 
  (SELECT 
     s3.snendo, 
     s3.srenbn, 
     s3.seisyu, 
     sum(s3.gokeis) as SUMgokeis
   FROM 
     f_seikyu AS s3
   WHERE s3.bunkbn = 0
   GROUP BY
     s3.snendo,
     s3.srenbn,
     s3.seisyu
   ) AS s4 ON s4.snendo = f_yoyakukyotu.ynendo AND
              s4.srenbn = f_yoyakukyotu.yrenbn AND 
              s4.seisyu = 'C'
LEFT JOIN 
  (SELECT 
     s5.snendo, 
     s5.srenbn, 
     s5.seieda, 
     s5.seisyu 
   FROM 
     f_seikyu AS s5 
   ) AS s6 ON s6.snendo = f_yoyakukyotu.ynendo AND 
              s6.srenbn = f_yoyakukyotu.yrenbn AND  
              s6.seisyu = 'C' 
LEFT JOIN 
  (SELECT 
     n3.snendo, 
     n3.srenbn, 
     n3.seieda, 
     n3.gokkin
   FROM 
     f_nyukin AS n3 
   ) AS n4 ON n4.snendo = s6.snendo AND 
              n4.srenbn = s6.srenbn AND 
              n4.seieda = s6.seieda 

LEFT JOIN 
  (SELECT 
     n.snendo, 
     n.srenbn,
     min(n.kakflg) as kakflg
   FROM 
     f_nyukin AS n
   GROUP BY
     n.snendo,
     n.srenbn
   ) AS f_nyukin ON f_nyukin.snendo = f_yoyakukyotu.ynendo AND 
                    f_nyukin.srenbn = f_yoyakukyotu.yrenbn 
WHERE 
 ( (f_seikyu.seisyu = 'S' or f_seikyu.seisyu = 'C') AND
  f_seikyu.bunkbn = 0 AND f_yoyakukyotu.dankai != 'M' and 
  ( f_yoyakukyotu.moyonm != '預り金' AND f_yoyakukyotu.moyonm != 'サポートサービス確定' ) ) AND 
  f_yoyakukyotu.kakflg = 2 AND
   f_yoyakukyotu.endymd = :d 
) as ex1 
ORDER BY 予約番号,請求種類 DESC
