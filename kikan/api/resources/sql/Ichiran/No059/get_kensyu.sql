-- 現行リソース get_kensyu.sql を写した。対象年月日の置きかえの印はバインド（場所ごとに名前を付ける）にする。2026-12-04 古屋さん依頼「集計：No.59 レイアウト指示書」
SELECT 
 case when A.heyacd = '2001' then '音楽工房ホール'
      when A.heyacd = '2003' then '23'
	  when A.heyacd = '2004' then '24'
      when A.heyacd = '2005' then '25'
      when A.heyacd = '2006' then '26'
      when A.heyacd = '2007' then '27'
      when A.heyacd = '3001' then '31'
      when A.heyacd = '3002' then '32'
      when A.heyacd = '3003' then '33'
      when A.heyacd = '3004' then '34'
      when A.heyacd = '3005' then '35'
      when A.heyacd = '3006' then '36'
      when A.heyacd = '3007' then '37'
      when A.heyacd = '3008' then '38'
      when A.heyacd = '4001' then '401'
      when A.heyacd = '4002' then '402'
      when A.heyacd = '4003' then '403'
      when A.heyacd = '4004' then '404'
      when A.heyacd = '4005' then '405'
      when A.heyacd = '5001' then '501'
      when A.heyacd = '5002' then '51'
      when A.heyacd = '5003' then '52'
      when A.heyacd = '6001' then '61'
      when A.heyacd = '6002' then '62' end as 部屋,

 A.TAIYMD as 使用日, 
 A.heyacd as 部屋CD,
 
 SUBSTRING(B1.kokkj,1,30) AS 主催者名A, 
 B1.DANKAI as 段階A,
 coalesce(B1.moyorya, '') as 催物A,
 
 SUBSTRING(B2.kokkj,1,30) AS 主催者名P, 
 B2.DANKAI as 段階P,
 coalesce(B2.moyorya, '') as 催物P,
 
 SUBSTRING(B3.kokkj,1,30) AS 主催者名N, 
 B3.DANKAI as 段階N,
 coalesce(B3.moyorya, '') as 催物N
   
 FROM f_yoyakujyokyo A 
 LEFT JOIN f_yoyakukyotu B1 ON (A.YOYANO1 = cast(trim(to_char(B1.YNENDO, '00')) || trim(to_char(B1.YRENBN, '00000')) as integer )) 
 LEFT JOIN f_yoyakukyotu B2 ON (A.YOYANO2 = cast(trim(to_char(B2.YNENDO, '00')) || trim(to_char(B2.YRENBN, '00000')) as integer ))
 LEFT JOIN f_yoyakukyotu B3 ON (A.YOYANO3 = cast(trim(to_char(B3.YNENDO, '00')) || trim(to_char(B3.YRENBN, '00000')) as integer ))
 
WHERE A.TAIYMD >= @siyoubs and A.TAIYMD < @siyoube 
AND (A.SISECD='21' AND A.HEYACD IN ('2001','2003','2004','2005','2006','2007','3001','3002','3003','3004','3005','3006','3007','3008','4001','4002','4003','4004','4005','5001','5002','5003','6001','6002')) 

ORDER BY 使用日,部屋CD 
