-- 現行リソース get_cong.sql を写した。対象年月日の置きかえの印はバインド（場所ごとに名前を付ける）にする。2026-12-04 古屋さん依頼「集計：No.59 レイアウト指示書」
SELECT 
 case when A.heyacd = '2001' then '２１'
      when A.heyacd = '2002' then '２２'
      when A.heyacd = '2003' then '２３'
      when A.heyacd = '3001' then '３１'
      when A.heyacd = '3002' then '３２'
      when A.heyacd = '4001' then '４１'
      when A.heyacd = '4002' then '４３'
      when A.heyacd = '4003' then '４４'
      when A.heyacd = '4005' then '４５'
      when A.heyacd = '5001' then '５１'
      when A.heyacd = '5002' then '５２'
      when A.heyacd = '5003' then '５３'
      when A.heyacd = '5004' then '５４' end as 部屋,
 A.TAIYMD as 使用日, 
 '0' as ソート, 
 A.heyacd as 部屋CD,
 
 A.YOYANO1 AS 予約番号A,
 D1.NIHONG AS 担当者名A,
 SUBSTRING(B1.kokkj,1,30) AS 主催者名A, 
 C1.statim AS 開始A,
 C1.endtim AS 終了A,
 B1.DANKAI as 段階A,
 coalesce(B1.moyorya, '') as 催物A,
 B1.chgsib as 打合A,
 C1.j_sta AS 準備開始A,
 C1.t_end AS 撤去終了A,
 
 A.YOYANO2 AS 予約番号P,
 D2.NIHONG AS 担当者名P,
 SUBSTRING(B2.kokkj,1,30) AS 主催者名P, 
 C2.statim AS 開始P,
 C2.endtim AS 終了P,
 B2.DANKAI as 段階P,
 coalesce(B2.moyorya, '') as 催物P,
 B2.chgsib as 打合P,
 C2.j_sta AS 準備開始P,
 C2.t_end AS 撤去終了P,
 
 A.YOYANO3  AS 予約番号N,
 D3.NIHONG AS 担当者名N,
 SUBSTRING(B3.kokkj,1,30) AS 主催者名N, 
 C3.statim AS 開始N,
 C3.endtim AS 終了N,
 B3.DANKAI as 段階N,
 coalesce(B3.moyorya, '') as 催物N,
 B3.chgsib as 打合N,
 C3.j_sta AS 準備開始N,
 C3.t_end AS 撤去終了N  
   
 FROM f_yoyakujyokyo A 
 LEFT JOIN f_yoyakukyotu B1 ON (A.YOYANO1 = cast(trim(to_char(B1.YNENDO, '00')) || trim(to_char(B1.YRENBN, '00000')) as integer )) 
 LEFT JOIN f_yoyakukyotu B2 ON (A.YOYANO2 = cast(trim(to_char(B2.YNENDO, '00')) || trim(to_char(B2.YRENBN, '00000')) as integer ))
 LEFT JOIN f_yoyakukyotu B3 ON (A.YOYANO3 = cast(trim(to_char(B3.YNENDO, '00')) || trim(to_char(B3.YRENBN, '00000')) as integer ))
 LEFT JOIN f_yoyakusyosai C1 ON (A.YOYANO1 = cast(trim(to_char(C1.YNENDO, '00')) || trim(to_char(C1.YRENBN, '00000')) as integer )) AND (A.YOYEDA1 = C1.YOYEDA) 
 LEFT JOIN f_yoyakusyosai C2 ON (A.YOYANO2 = cast(trim(to_char(C2.YNENDO, '00')) || trim(to_char(C2.YRENBN, '00000')) as integer )) AND (A.YOYEDA2 = C2.YOYEDA) 
 LEFT JOIN f_yoyakusyosai C3 ON (A.YOYANO3 = cast(trim(to_char(C3.YNENDO, '00')) || trim(to_char(C3.YRENBN, '00000')) as integer )) AND (A.YOYEDA3 = C3.YOYEDA) 
 LEFT JOIN m_code D1 ON ( cast(trim(to_char(B1.TANTCD1, '00000')) as text ) = D1.CD ) AND (D1.CDSYU = 'OPECD' ) 
 LEFT JOIN m_code D2 ON ( cast(trim(to_char(B2.TANTCD1, '00000')) as text ) = D2.CD ) AND (D2.CDSYU = 'OPECD' ) 
 LEFT JOIN m_code D3 ON ( cast(trim(to_char(B3.TANTCD1, '00000')) as text ) = D3.CD ) AND (D3.CDSYU = 'OPECD' ) 
 
WHERE A.TAIYMD >= @siyoubs and A.TAIYMD < @siyoube 
AND (A.SISECD='03' AND A.HEYACD IN ('2001','2002','2003','3001','3002','4001','4002','4003','4005','5001','5002','5003','5004')) 

UNION ALL 
SELECT 
 case when A.heyacd = '2001' then '音楽工房ホール'
      when A.heyacd = '6002' then '６２研修交流室' end as 部屋,
 A.TAIYMD as 使用日, 
 '1' as ソート, 
 A.heyacd as 部屋CD,
 
 A.YOYANO1 AS 予約番号A,
 D1.NIHONG AS 担当者名A,
 SUBSTRING(B1.kokkj,1,30) AS 主催者名A, 
 C1.statim AS 開始A,
 C1.endtim AS 終了A,
 B1.DANKAI as 段階A,
 coalesce(B1.moyorya, '') as 催物A,
 B1.chgsib as 打合A,
 C1.j_sta AS 準備開始A,
 C1.t_end AS 撤去終了A,
 
 A.YOYANO2 AS 予約番号P,
 D2.NIHONG AS 担当者名P,
 SUBSTRING(B2.kokkj,1,30) AS 主催者名P, 
 C2.statim AS 開始P,
 C2.endtim AS 終了P,
 B2.DANKAI as 段階P,
 coalesce(B2.moyorya, '') as 催物P,
 B2.chgsib as 打合P,
 C2.j_sta AS 準備開始P,
 C2.t_end AS 撤去終了P,
 
 A.YOYANO3  AS 予約番号N,
 D3.NIHONG AS 担当者名N,
 SUBSTRING(B3.kokkj,1,30) AS 主催者名N, 
 C3.statim AS 開始N,
 C3.endtim AS 終了N,
 B3.DANKAI as 段階N,
 coalesce(B3.moyorya, '') as 催物N,
 B3.chgsib as 打合N,
 C3.j_sta AS 準備開始N,
 C3.t_end AS 撤去終了N  

 FROM f_yoyakujyokyo A 
 LEFT JOIN f_yoyakukyotu B1 ON (A.YOYANO1 = cast(trim(to_char(B1.YNENDO, '00')) || trim(to_char(B1.YRENBN, '00000')) as integer )) 
 LEFT JOIN f_yoyakukyotu B2 ON (A.YOYANO2 = cast(trim(to_char(B2.YNENDO, '00')) || trim(to_char(B2.YRENBN, '00000'))as integer ))
 LEFT JOIN f_yoyakukyotu B3 ON (A.YOYANO3 = cast(trim(to_char(B3.YNENDO, '00')) || trim(to_char(B3.YRENBN, '00000'))as integer ))
 LEFT JOIN f_yoyakusyosai C1 ON (A.YOYANO1 = cast(trim(to_char(C1.YNENDO, '00')) || trim(to_char(C1.YRENBN, '00000'))as integer )) AND (A.YOYEDA1 = C1.YOYEDA) 
 LEFT JOIN f_yoyakusyosai C2 ON (A.YOYANO2 = cast(trim(to_char(C2.YNENDO, '00')) || trim(to_char(C2.YRENBN, '00000'))as integer )) AND (A.YOYEDA2 = C2.YOYEDA) 
 LEFT JOIN f_yoyakusyosai C3 ON (A.YOYANO3 = cast(trim(to_char(C3.YNENDO, '00')) || trim(to_char(C3.YRENBN, '00000'))as integer )) AND (A.YOYEDA3 = C3.YOYEDA) 
 LEFT JOIN m_code D1 ON ( cast(trim(to_char(B1.TANTCD1, '00000')) as text ) = D1.CD ) AND (D1.CDSYU = 'OPECD' ) 
 LEFT JOIN m_code D2 ON ( cast(trim(to_char(B2.TANTCD1, '00000')) as text ) = D2.CD ) AND (D2.CDSYU = 'OPECD' ) 
 LEFT JOIN m_code D3 ON ( cast(trim(to_char(B3.TANTCD1, '00000')) as text ) = D3.CD ) AND (D3.CDSYU = 'OPECD' ) 
WHERE A.TAIYMD >= @siyoubs and A.TAIYMD < @siyoube 
AND (A.SISECD='21' AND A.HEYACD IN ('2001','6002')) 
ORDER BY 使用日,ソート,部屋CD 
