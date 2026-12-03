-- 現行リソース get_cyu.sql を写した。対象年月の置きかえの印はバインド（:ym1・:ym2 …）にする。2026-12-04 古屋さん依頼「集計：No.61 催物予定表（技術用）」
SELECT distinct 
 B.SIYOUB as 使用日, 
 B.HEYACD as 部屋CD, 
 case when B.HEYACD  = '0001' then coalesce(SUBSTRING(A.kokrya ,1,19),'') else '' end 主催者名,
 case when B.HEYACD  = '0001' then coalesce(SUBSTRING(A.moyorya,1,21),'') else '' end 催事名, 
 case when B.HEYACD  = '0001' then coalesce(coalesce(b.siyouh1, '') || coalesce(b.siyouh2, ''),'') else '' end 使用時間帯, 
 case when B.HEYACD  = '0001' then Trim(to_char(A.ynendo, '00')) || Trim(to_char(A.yrenbn, '00000')) else '' end 予約番号,  
 case when B.HEYACD  = '0001' and A.saiji = 1 then '大規模'
      when B.HEYACD  = '0001' and A.saiji = 2 then '中規模'
      when B.HEYACD  = '0001' and A.saiji = 3 then '小規模' 
      when B.HEYACD  = '0001' and A.saiji = 4 then '極小規模' 
      when B.HEYACD  = '0001' and A.saiji = 5 then 'その他'  else '' end 規模,
 case when B.HEYACD  = '1001' then coalesce(coalesce(c.siyouh1, '') || coalesce(c.siyouh2, ''),'') else '' end リハ1,
 case when B.HEYACD  = '1002' then coalesce(coalesce(d.siyouh1, '') || coalesce(d.siyouh2, ''),'') else '' end リハ2,
 CASE WHEN B.HEYACD  = '1001' THEN coalesce(SUBSTRING(A.kokrya,1,19),'') ELSE '' end リハ主催者名1,
 case when B.HEYACD  = '1002' THEN coalesce(SUBSTRING(A.kokrya,1,19),'') ELSE '' end リハ主催者名2,
 B.STATIM as 開始時間 
FROM f_yoyakukyotu A INNER JOIN f_yoyakusyosai B ON (A.YRENBN = B.YRENBN) AND (A.YNENDO = B.YNENDO)
     LEFT JOIN f_yoyakusyosai C ON (A.YRENBN = C.YRENBN) AND (A.YNENDO = C.YNENDO) AND C.SISECD='01' AND C.HEYACD = '1001' AND B.SIYOUB = C.SIYOUB AND C.TORFLG=0  
     LEFT JOIN f_yoyakusyosai D ON (A.YRENBN = D.YRENBN) AND (A.YNENDO = D.YNENDO) AND D.SISECD='01' AND D.HEYACD = '1002' AND B.SIYOUB = D.SIYOUB AND D.TORFLG=0  
WHERE (A.DANKAI='1' Or A.DANKAI='2' Or A.DANKAI='3' Or A.DANKAI='4' Or A.DANKAI='5' Or A.DANKAI='9' Or A.DANKAI='H') 
AND B.SISECD='01' AND (B.HEYACD='0001' OR B.HEYACD='1001' OR B.HEYACD='1002') AND B.TORFLG=0 
AND B.SIYOUB/100=@siyoub 
ORDER By 使用日,部屋CD,開始時間
