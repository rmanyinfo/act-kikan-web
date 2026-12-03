-- misyu_yoyakukakutei（利用終了日の予約（前受金・未収金）。@SYUYMD）。現行 Act.Kakutei.ZandakaCheck の SQL リソースをそのまま写したもの（'@名前' はバインドにした）。2026-12-04 古屋さん依頼「お金：No.50 残高チェック表」
select 状態,顧客種別,予約番号, 利用終了日 ,顧客名,前受金,未収金 from (
SELECT CASE WHEN f_yoyakukyotu.kakflg = 0 THEN '未処理' 
            WHEN f_yoyakukyotu.kakflg = 1 THEN '処理中' 
            WHEN f_yoyakukyotu.kakflg = 2 THEN '確定済' 
            ELSE '確定取消' END 状態,
       CASE WHEN f_yoyakukyotu.gyocd != 12 THEN '一般のみ' ELSE '財団のみ' END 顧客種別,
       CASE WHEN n3.kakflg = 9 THEN '*' || Trim(to_char(f_yoyakukyotu.ynendo, '00')) || Trim(to_char(f_yoyakukyotu.yrenbn, '00000')) 
           ELSE Trim(to_char(f_yoyakukyotu.ynendo, '00')) || Trim(to_char(f_yoyakukyotu.yrenbn, '00000')) END 予約番号,
       f_yoyakukyotu.endymd AS 利用終了日,
       f_seikyu.seisyu AS 請求種類,
       f_yoyakukyotu.kokcd AS 顧客コード,
       f_yoyakukyotu.kokkj AS 顧客名,
       CASE WHEN f_yoyakukyotu.rieflg = 0 THEN '公' ELSE '収' END 利益,
       f_seikyu.gokeir - f_seikyu.ssryor as 請求済使用料,
       f_yoyakukyotu.gokeir - f_yoyakukyotu.zatur - f_yoyakukyotu.ssryo as 施設使用料,
       f_yoyakukyotu.zatur as 雑収入,
       f_yoyakukyotu.gokeir - f_yoyakukyotu.ssryo as 使用料合計,
          
	   CASE WHEN COALESCE(f_yoyakukyotu.gokeir - f_yoyakukyotu.ssryo,0) - COALESCE(前受金,0) >= 0
	        THEN COALESCE(前受金,0) 
	        ELSE COALESCE(f_yoyakukyotu.gokeir - f_yoyakukyotu.ssryo,0)
	   END as 前受金,
       
	   CASE WHEN COALESCE(f_yoyakukyotu.gokeir - f_yoyakukyotu.ssryo,0) - COALESCE(前受金,0) >= 0
	        THEN COALESCE(f_yoyakukyotu.gokeir - f_yoyakukyotu.ssryo,0) - COALESCE(前受金,0)
	        ELSE 0
	   END as 未収金,

	   f_yoyakukyotu.gokeir - f_yoyakukyotu.ssryo - ( f_seikyu.gokeir - f_seikyu.ssryor) as 使用料差額,
       f_yoyakukyotu.sftng as 市負担金額,
       Trim(to_char(f_seikyu.snendo, '00')) || Trim(to_char(f_seikyu.srenbn, '00000')) || '-' || Trim(to_char(f_seikyu.seieda, '00')) AS 請求番号,
       f_yoyakukyotu.moyonm AS 催物名,
       f_yoyakukyotu.kakflg AS 確定処理フラグ,
       f_yoyakukyotu.rewymd AS 確定処理日,
       n3.kakflg AS 入金確定済フラグ, 
       s7.azuzan AS 預り金残高 ,
       f_yoyakukyotu.gokeir - f_yoyakukyotu.zatur - f_yoyakukyotu.ssryo - f_yoyakukyotu.sftng as 市負担抜き施設使用料,
       f_yoyakukyotu.gokeir - f_yoyakukyotu.ssryo - f_yoyakukyotu.sftng as 市負担抜き使用料合計,
	   
	   CASE WHEN COALESCE(f_yoyakukyotu.gokeir - f_yoyakukyotu.ssryo,0) - COALESCE(前受金,0) >= 0
	        THEN COALESCE(f_yoyakukyotu.gokeir - f_yoyakukyotu.ssryo,0) - COALESCE(前受金,0) - f_yoyakukyotu.sftng
	        ELSE 0
	   END as 市負担抜き未収金

FROM f_yoyakukyotu
           LEFT JOIN ( SELECT s.snendo, s.srenbn, max(s.seieda) as maxeda
                         FROM f_seikyu AS s
                        WHERE s.bunkbn = 0 GROUP BY s.snendo, s.srenbn
                     ) AS s2 ON s2.snendo = f_yoyakukyotu.ynendo AND
                                s2.srenbn = f_yoyakukyotu.yrenbn
           LEFT JOIN f_seikyu ON f_seikyu.snendo = s2.snendo AND
                                 f_seikyu.srenbn = s2.srenbn AND
                                 f_seikyu.seieda = s2.maxeda 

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
     LEFT JOIN ( SELECT n2.snendo, n2.srenbn, 9 as kakflg
                           FROM f_nyukin AS n2
                          WHERE n2.kakflg <> 2 GROUP BY n2.snendo, n2.srenbn
                       ) AS n3 ON n3.snendo = f_yoyakukyotu.ynendo AND 
                                  n3.srenbn = f_yoyakukyotu.yrenbn 
      LEFT JOIN ( SELECT s.snendo, s.srenbn, max(s.seieda) as maxeda
                           FROM f_seikyu AS s
                          WHERE s.bunkbn = 0 GROUP BY s.snendo, s.srenbn
                       ) AS s3 ON s3.snendo = f_yoyakukyotu.ynendo AND
                                  s3.srenbn = f_yoyakukyotu.yrenbn
          LEFT JOIN ( SELECT * FROM f_seikyu ) AS s7 ON s7.snendo = s3.snendo AND
                                                           s7.srenbn = s3.srenbn AND
                                                           s7.seieda = s3.maxeda        
 WHERE (f_yoyakukyotu.torflg = 2 AND f_yoyakukyotu.penar != 0 AND f_yoyakukyotu.gyocd != 12) OR 
      (f_yoyakukyotu.dankai != 'M' AND f_yoyakukyotu.dankai != '7' and f_yoyakukyotu.dankai != '9' and f_yoyakukyotu.dankai != 'H') and 
      (f_yoyakukyotu.moyonm != '預り金' AND f_yoyakukyotu.moyonm != 'サポートサービス預り金' AND f_yoyakukyotu.moyonm != 'サポートサービス確定' AND f_yoyakukyotu.moyonm != 'サポートサービス支払') AND
	  NOT ( f_yoyakukyotu.torflg = 2 AND (f_yoyakukyotu.gokeir - f_yoyakukyotu.ssryo) = 0 ) AND
	  f_yoyakukyotu.ssryo != f_yoyakukyotu.gokeir 
	  AND ( f_yoyakukyotu.kakflg = 0 or f_yoyakukyotu.kakflg = 1 or f_yoyakukyotu.kakflg = 2 or f_yoyakukyotu.kakflg = 3) AND f_yoyakukyotu.gyocd != 12

	  ) as chk 
	  where 利用終了日 = :syuymd