-- 現行リソース get_data.sql を写した（@siyoub はバインド :siyoub〜:siyoub_4 にした。現行は文字を置きかえ）。2026-12-04 古屋さん依頼「一覧：No.60 月間利用予定表」
SELECT distinct
 B.SIYOUB as 使用日,
 case when b.youbcd = 1 then '（日）'
      when b.youbcd = 2 then '（月）'
      when b.youbcd = 3 then '（火）'
      when b.youbcd = 4 then '（水）'
      when b.youbcd = 5 then '（木）'
      when b.youbcd = 6 then '（金）'
      when b.youbcd = 7 then '（土）' end as 曜日,
 b.siyouh1 || b.siyouh2 AS 使用時間帯,
CASE
when b.siyouh1 || b.siyouh2 = 'A' then 1
when b.siyouh1 || b.siyouh2 = 'AP' then 2
when b.siyouh1 || b.siyouh2 = 'P' then 3
when b.siyouh1 || b.siyouh2 = 'PN' then 4
when b.siyouh1 || b.siyouh2 = 'N' then 5
when b.siyouh1 || b.siyouh2 = 'Z' then 6
end AS 時間帯,
 b.sisecd as 施設コード,  
 case when b.sisecd = '02' then '大ホール'
      when b.sisecd = '01' then '中ホール' end as 施設,
 '' as 部屋コード,'' AS 使用部屋,
 SUBSTRING(A.moyorya,1,21) AS 催事名,
 SUBSTRING(A.kokrya,1,19) AS 主催者名,
 A.DANKAI AS 予約段階, A.ynendo AS 年度, A.yrenbn AS 連番
FROM f_yoyakukyotu A INNER JOIN f_yoyakusyosai B ON (A.YRENBN = B.YRENBN) AND (A.YNENDO = B.YNENDO)
WHERE (A.DANKAI='1' Or A.DANKAI='2' Or A.DANKAI='3' Or A.DANKAI='4' Or A.DANKAI='5' Or A.DANKAI='9' Or A.DANKAI='H') 
AND (
(B.SISECD='02' AND B.HEYACD IN ('0002','0004')) OR 
(B.SISECD='01' AND B.HEYACD = '0001')
) AND B.TORFLG=0 
AND B.SIYOUB/100=:siyoub
UNION ALL 
SELECT distinct
 B.SIYOUB as 使用日,
 case when b.youbcd = 1 then '（日）'
      when b.youbcd = 2 then '（月）'
      when b.youbcd = 3 then '（火）'
      when b.youbcd = 4 then '（水）'
      when b.youbcd = 5 then '（木）'
      when b.youbcd = 6 then '（金）'
      when b.youbcd = 7 then '（土）' end as 曜日,
 b.siyouh1 || b.siyouh2 AS 使用時間帯,
 CASE
when b.siyouh1 || b.siyouh2 = 'A' then 1
when b.siyouh1 || b.siyouh2 = 'AP' then 2
when b.siyouh1 || b.siyouh2 = 'P' then 3
when b.siyouh1 || b.siyouh2 = 'PN' then 4
when b.siyouh1 || b.siyouh2 = 'N' then 5
when b.siyouh1 || b.siyouh2 = 'Z' then 6
end AS 時間帯,
 b.sisecd as 施設コード, 
 '展示' as 施設, B.HEYACD as 部屋コード,
 case when b.heyacd = '1001' then '全'
      when b.heyacd = '1002' then '１'
      when b.heyacd = '1003' then '２'
      when b.heyacd = '1004' then '３'
      when b.heyacd = '1005' then '１２'
      when b.heyacd = '1006' then '２３' end as 使用部屋,
 SUBSTRING(A.moyorya,1,21) AS 催事名,
 SUBSTRING(A.kokrya,1,19) AS 主催者名,
 A.DANKAI AS 予約段階, A.ynendo AS 年度, A.yrenbn AS 連番
FROM f_yoyakukyotu A INNER JOIN f_yoyakusyosai B ON (A.YRENBN = B.YRENBN) AND (A.YNENDO = B.YNENDO) 
WHERE (A.DANKAI='1' Or A.DANKAI='2' Or A.DANKAI='3' Or A.DANKAI='4' Or A.DANKAI='5' Or A.DANKAI='9' Or A.DANKAI='H') 
AND (B.SISECD='11' AND B.HEYACD IN ('1001','1002','1003','1004','1005','1006')) 
AND B.TORFLG=0 
AND B.SIYOUB/100=:siyoub_2
UNION ALL 
SELECT distinct
 B.SIYOUB as 使用日,
 case when b.youbcd = 1 then '（日）'
      when b.youbcd = 2 then '（月）'
      when b.youbcd = 3 then '（火）'
      when b.youbcd = 4 then '（水）'
      when b.youbcd = 5 then '（木）'
      when b.youbcd = 6 then '（金）'
      when b.youbcd = 7 then '（土）' end as 曜日,
 b.siyouh1 || b.siyouh2 AS 使用時間帯,
 CASE
when b.siyouh1 || b.siyouh2 = 'A' then 1
when b.siyouh1 || b.siyouh2 = 'AP' then 2
when b.siyouh1 || b.siyouh2 = 'P' then 3
when b.siyouh1 || b.siyouh2 = 'PN' then 4
when b.siyouh1 || b.siyouh2 = 'N' then 5
when b.siyouh1 || b.siyouh2 = 'Z' then 6
end AS 時間帯,
 b.sisecd as 施設コード, 
 'コングレス' as 施設, B.HEYACD as 部屋コード,
 case when b.heyacd = '0003' then '全'
      when b.heyacd = '2001' then '21'
      when b.heyacd = '2002' then '22'
      when b.heyacd = '2003' then '23'
      when b.heyacd = '2004' then '22-23'
      when b.heyacd = '3001' then '31'
      when b.heyacd = '3002' then '32'
      when b.heyacd = '4001' then '41'
      when b.heyacd = '4002' then '43'
      when b.heyacd = '4003' then '44'
	  when b.heyacd = '4004' then '43-44'
      when b.heyacd = '4005' then '45'
      when b.heyacd = '5001' then '51'
      when b.heyacd = '5002' then '52'
      when b.heyacd = '5003' then '53'
      when b.heyacd = '5004' then '54'
	  when b.heyacd = '5005' then '52-53'
      when b.heyacd = '5006' then '53-54'
      when b.heyacd = '5007' then '52-54' end as 使用部屋,
 SUBSTRING(A.moyorya,1,21) AS 催事名,
 SUBSTRING(A.kokrya,1,19) AS 主催者名,
 A.DANKAI AS 予約段階, A.ynendo AS 年度, A.yrenbn AS 連番
FROM f_yoyakukyotu A INNER JOIN f_yoyakusyosai B ON (A.YRENBN = B.YRENBN) AND (A.YNENDO = B.YNENDO) 
WHERE (A.DANKAI='1' Or A.DANKAI='2' Or A.DANKAI='3' Or A.DANKAI='4' Or A.DANKAI='5' Or A.DANKAI='9' Or A.DANKAI='H') 
AND (B.SISECD='03' AND B.HEYACD IN ('0003','2001','2002','2003','2004','3001','3002',
'4001','4002','4003','4004','4005','5001','5002','5003','5004','5005','5006','5007')) 
AND B.TORFLG=0 
AND B.SIYOUB/100=:siyoub_3
UNION ALL 
SELECT distinct
 B.SIYOUB as 使用日,
 case when b.youbcd = 1 then '（日）'
      when b.youbcd = 2 then '（月）'
      when b.youbcd = 3 then '（火）'
      when b.youbcd = 4 then '（水）'
      when b.youbcd = 5 then '（木）'
      when b.youbcd = 6 then '（金）'
      when b.youbcd = 7 then '（土）' end as 曜日,
 b.siyouh1 || b.siyouh2 AS 使用時間帯,
 CASE
when b.siyouh1 || b.siyouh2 = 'A' then 1
when b.siyouh1 || b.siyouh2 = 'AP' then 2
when b.siyouh1 || b.siyouh2 = 'P' then 3
when b.siyouh1 || b.siyouh2 = 'PN' then 4
when b.siyouh1 || b.siyouh2 = 'N' then 5
when b.siyouh1 || b.siyouh2 = 'Z' then 6
end AS 時間帯,
 b.sisecd as 施設コード,
 '研修' as 施設, B.HEYACD as 部屋コード,
 case when b.heyacd = '0005' then '全'
      when b.heyacd = '0006' then '2-3F'
      when b.heyacd = '0007' then '4-6F'
      when b.heyacd = '0008' then '2F'
      when b.heyacd = '2001' then '21'
      when b.heyacd = '6002' then '62' end as 使用部屋,
 SUBSTRING(A.moyorya,1,21) AS 催事名,
 SUBSTRING(A.kokrya,1,19) AS 主催者名,
 A.DANKAI AS 予約段階, A.ynendo AS 年度, A.yrenbn AS 連番
FROM f_yoyakukyotu A INNER JOIN f_yoyakusyosai B ON (A.YRENBN = B.YRENBN) AND (A.YNENDO = B.YNENDO) 
WHERE (A.DANKAI='1' Or A.DANKAI='2' Or A.DANKAI='3' Or A.DANKAI='4' Or A.DANKAI='5' Or A.DANKAI='9' Or A.DANKAI='H') 
AND (B.SISECD='21' AND B.HEYACD IN ('0005','0006','0007','0008','2001','6002'))
AND B.TORFLG=0 
AND B.SIYOUB/100=:siyoub_4
ORDER BY 使用日,施設コード,使用部屋,時間帯;
