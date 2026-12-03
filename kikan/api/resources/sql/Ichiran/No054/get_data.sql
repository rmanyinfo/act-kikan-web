-- 現行リソース get_data.sql を写した。年度の始め・終わり（taiymStart・taiymEnd）はバインドにする。ほかの置きかえの印は画面の選択で決まった文字・部屋の条件（コントローラで置きかえ）。2026-12-04 古屋さん依頼「集計：No.54 施設別稼働率集計情報」
SELECT
 A.施設コード,
 A.施設名称,
 A.月,
 CASE WHEN A.利用実数（日） = 0 THEN '0.0%'
 ELSE    
 TRIM(TO_CHAR((A.利用実数（日）*100.00/A.利用可能数（日）*1.00),'990.9%')) END AS 利用率（日）,   
 coalesce(A.利用可能数（日）,0) as 利用可能数（日）,
 coalesce(A.利用実数（日）,0) as 利用実数（日）,
 coalesce(A.財団事業（日）,0) as 財団事業（日）,
 coalesce(A.利用実数（日）,0) - coalesce(A.財団事業（日）,0) AS その他（日）,
 coalesce(A.入場者数（人）,0) as 入場者数（人）,
 CASE WHEN A.利用実数（区分） = 0 THEN '0.0%'
 ELSE
 coalesce(TRIM(TO_CHAR((A.利用実数（区分）*100.00/A.利用可能数（区分）*1.00),'990.9%')),'.0%') END AS 利用率（区分）,
 coalesce(A.利用可能数（区分）,0) as 利用可能数（区分）,
 coalesce(A.利用実数（区分）,0) as 利用実数（区分）,
 coalesce(A.財団事業（区分）,0) as 財団事業（区分）,
 coalesce(A.利用実数（区分）,0) - coalesce(A.財団事業（区分）,0) AS その他（区分）
FROM (
SELECT
 1 AS SORTNO, TAIYM,
 SISECD AS 施設コード,
 'コングレスセンター' AS 施設名称,
 MOD(TAIYM,100) || '月' AS 月,
 ((select COUNT(TAIYMD) FROM ( SELECT DISTINCT TAIYMD,SISECD,HEYACD FROM tmp_kadoubi WHERE SISECD = A.SISECD @tmp_tenkenSIBO AND @heyacd1 AND TAIYM = A.TAIYM ) Y  ) 
- (SELECT COUNT(TAIYMD) FROM (
    SELECT DISTINCT TAIYMD,SISECD,HEYACD 
	FROM tmp_tenkenjyokyo 
	WHERE SISECD = A.SISECD @tmp_tenkenSIBO 
	AND @heyacd1
	AND TAIYM = A.TAIYM ) Y ) ) AS 利用可能数（日）,
(SELECT COUNT(*) FROM (
SELECT DISTINCT TAIYMD, SISECD, HEYACD FROM @tmp_yoyakujyokyo
WHERE DANKAI <> '9'
AND SISECD = A.SISECD
AND @heyacd1
AND TAIYM = A.TAIYM) Z) AS 利用実数（日）,
(SELECT COALESCE(SUM(x.NINZU1+x.NINZU2),0) AS 人数 FROM 
 (select * FROM 
 (select q.*,	
  COALESCE( Case substr(q.siyoub::text, 7, 2)
   when '01' then z.sitei01 when '02' then z.sitei02 when '03' then z.sitei03 when '04' then z.sitei04 when '05' then z.sitei05 
   when '06' then z.sitei06 when '07' then z.sitei07 when '08' then z.sitei08 when '09' then z.sitei09 when '10' then z.sitei10 
   when '11' then z.sitei11 when '12' then z.sitei12 when '13' then z.sitei13 when '14' then z.sitei14 when '15' then z.sitei15 
   when '16' then z.sitei16 when '17' then z.sitei17 when '18' then z.sitei18 when '19' then z.sitei19 when '20' then z.sitei20 
   when '21' then z.sitei21 when '22' then z.sitei22 when '23' then z.sitei23 when '24' then z.sitei24 when '25' then z.sitei25 
   when '26' then z.sitei26 when '27' then z.sitei27 when '28' then z.sitei28 when '29' then z.sitei29 when '30' then z.sitei30 
   else z.sitei31 End , '') As syukubi 
   FROM F_YOYAKUSYOSAI as q 
    LEFT JOIN (SELECT taiym, sisecd, sitei01, sitei02, sitei03, sitei04, sitei05, sitei06, sitei07, sitei08, sitei09, sitei10, 
                                      sitei11, sitei12, sitei13, sitei14, sitei15, sitei16, sitei17, sitei18, sitei19, sitei20, 
 		                              sitei21, sitei22, sitei23, sitei24, sitei25, sitei26, sitei27, sitei28, sitei29, sitei30, sitei31 FROM m_calendar 
              ) z ON substr(q.siyoub::text,1,6) = z.taiym::text and q.sisecd = z.sisecd )
 AS B INNER JOIN F_YOYAKUKYOTU AS C 
ON (B.YRENBN = C.YRENBN) AND (B.YNENDO = C.YNENDO) WHERE @cdankai 
B.SIYOUB/100=A.TAIYM  AND B.TORFLG=0 AND B.SISECD = A.SISECD
AND ((HEYACD>='2001' AND HEYACD<='2003') OR (HEYACD>='3001' AND HEYACD<='3002')
OR (HEYACD>='4001' AND HEYACD<='4005') OR (HEYACD>='5001' AND HEYACD<='5004')
OR HEYACD='0003' OR HEYACD='2004' 
OR HEYACD='4004' OR HEYACD='5005' 
OR  HEYACD='5006' OR HEYACD = '5007')) 
@SYOSAISQL1
AS 入場者数（人）,
(SELECT COUNT(*) FROM (
SELECT DISTINCT TAIYMD, SISECD, HEYACD FROM @tmp_yoyakujyokyo
WHERE DANKAI <> '9'
AND SISECD = A.SISECD
AND GYOCD = '12'
AND @heyacd1
AND TAIYM = A.TAIYM) Z) AS 財団事業（日）,
(select COUNT(TAIYMD) FROM ( SELECT DISTINCT TAIYMD,SISECD,HEYACD FROM tmp_kadoubi WHERE SISECD = A.SISECD @tmp_tenkenSIBO AND @heyacd1 AND TAIYM = A.TAIYM ) Y  ) * 3 - 
(SELECT COUNT(*) FROM @tmp_yoyakujyokyo
	WHERE SISECD = A.SISECD 
	AND @heyacd1
	AND DANKAI = '9'
	AND TAIYM = A.TAIYM) AS 利用可能数（区分）,
(SELECT COUNT(*) FROM @tmp_yoyakujyokyo
	WHERE SISECD = A.SISECD 
	AND @heyacd1
	AND DANKAI <> '9'
	AND TAIYM = A.TAIYM) AS 利用実数（区分）,
(SELECT COUNT(*) FROM @tmp_yoyakujyokyo
	WHERE SISECD = A.SISECD 
	AND @heyacd1
	AND DANKAI <> '9'
	AND TAIYM = A.TAIYM
	AND GYOCD = '12'
) AS 財団事業（区分）
FROM M_CALENDAR AS A
WHERE A.SISECD = '03'
AND TAIYM >= @taiymStart
AND TAIYM <= @taiymEnd
UNION ALL
SELECT
 2 AS SORTNO, TAIYM,
 SISECD AS 施設コード,
 '研修交流センター　音楽工房ホール' AS 施設名称,
 MOD(TAIYM,100) || '月' AS 月,
 (((select COUNT(TAIYMD) FROM ( SELECT DISTINCT TAIYMD,SISECD,HEYACD FROM tmp_kadoubi WHERE SISECD = A.SISECD @tmp_tenkenSIBO AND @heyacd2 AND TAIYM = A.TAIYM ) Y  ) - 
 (SELECT COUNT(TAIYMD) FROM (
    SELECT DISTINCT TAIYMD,SISECD,HEYACD 
	FROM tmp_tenkenjyokyo 
	WHERE SISECD = A.SISECD @tmp_tenkenSIBO 
	AND @heyacd2
	AND TAIYM = A.TAIYM ) Y
 ) 
 ) ) AS 利用可能数（日）,
(SELECT COUNT(*) FROM (
SELECT DISTINCT TAIYMD, SISECD, HEYACD FROM @tmp_yoyakujyokyo
WHERE DANKAI <> '9'
AND SISECD = A.SISECD
AND @heyacd2
AND TAIYM = A.TAIYM) Z) AS 利用実数（日）,
(SELECT COALESCE(SUM(x.NINZU1+x.NINZU2),0) AS 人数 FROM 
 (select * FROM 
 (select q.*,	
  COALESCE( Case substr(q.siyoub::text, 7, 2)
   when '01' then z.sitei01 when '02' then z.sitei02 when '03' then z.sitei03 when '04' then z.sitei04 when '05' then z.sitei05 
   when '06' then z.sitei06 when '07' then z.sitei07 when '08' then z.sitei08 when '09' then z.sitei09 when '10' then z.sitei10 
   when '11' then z.sitei11 when '12' then z.sitei12 when '13' then z.sitei13 when '14' then z.sitei14 when '15' then z.sitei15 
   when '16' then z.sitei16 when '17' then z.sitei17 when '18' then z.sitei18 when '19' then z.sitei19 when '20' then z.sitei20 
   when '21' then z.sitei21 when '22' then z.sitei22 when '23' then z.sitei23 when '24' then z.sitei24 when '25' then z.sitei25 
   when '26' then z.sitei26 when '27' then z.sitei27 when '28' then z.sitei28 when '29' then z.sitei29 when '30' then z.sitei30 
   else z.sitei31 End , '') As syukubi 
   FROM F_YOYAKUSYOSAI as q 
    LEFT JOIN (SELECT taiym, sisecd, sitei01, sitei02, sitei03, sitei04, sitei05, sitei06, sitei07, sitei08, sitei09, sitei10, 
                                      sitei11, sitei12, sitei13, sitei14, sitei15, sitei16, sitei17, sitei18, sitei19, sitei20, 
 		                              sitei21, sitei22, sitei23, sitei24, sitei25, sitei26, sitei27, sitei28, sitei29, sitei30, sitei31 FROM m_calendar 
              ) z ON substr(q.siyoub::text,1,6) = z.taiym::text and q.sisecd = z.sisecd )
 AS B INNER JOIN F_YOYAKUKYOTU AS C 
ON (B.YRENBN = C.YRENBN) AND (B.YNENDO = C.YNENDO) WHERE @cdankai 
B.SIYOUB/100=A.TAIYM  AND B.TORFLG=0 AND B.SISECD = A.SISECD
AND @heyacd2) 
@SYOSAISQL1
AS 入場者数（人）,
(SELECT COUNT(*) FROM (
SELECT DISTINCT TAIYMD, SISECD, HEYACD FROM @tmp_yoyakujyokyo
WHERE DANKAI <> '9'
AND SISECD = A.SISECD
AND GYOCD = '12'
AND @heyacd2
AND TAIYM = A.TAIYM) Z) AS 財団事業（日）,
(select COUNT(TAIYMD) FROM ( SELECT DISTINCT TAIYMD,SISECD,HEYACD FROM tmp_kadoubi WHERE SISECD = A.SISECD @tmp_tenkenSIBO AND @heyacd2 AND TAIYM = A.TAIYM ) Y  )  * 3 - 
(SELECT COUNT(*) FROM @tmp_yoyakujyokyo
	WHERE SISECD = A.SISECD 
	AND @heyacd2
	AND DANKAI = '9'
	AND TAIYM = A.TAIYM) AS 利用可能数（区分）,
(SELECT COUNT(*) FROM @tmp_yoyakujyokyo
	WHERE SISECD = A.SISECD 
	AND @heyacd2
	AND DANKAI <> '9'
	AND TAIYM = A.TAIYM) AS 利用実数（区分）,
(SELECT COUNT(*) FROM @tmp_yoyakujyokyo
	WHERE SISECD = A.SISECD 
	AND @heyacd2
	AND DANKAI <> '9'
	AND TAIYM = A.TAIYM
	AND GYOCD = '12'
) AS 財団事業（区分）
FROM M_CALENDAR AS A
WHERE A.SISECD = '21'
AND TAIYM >= @taiymStart
AND TAIYM <= @taiymEnd
UNION ALL
SELECT
 3 AS SORTNO, TAIYM,
 SISECD AS 施設コード,
 '研修交流センター　音楽セミナー室' AS 施設名称,
 MOD(TAIYM,100) || '月' AS 月,
 (((select COUNT(TAIYMD) FROM ( SELECT DISTINCT TAIYMD,SISECD,HEYACD FROM tmp_kadoubi WHERE SISECD = A.SISECD @tmp_tenkenSIBO AND @heyacd3 AND TAIYM = A.TAIYM ) Y  ) - 
 (SELECT COUNT(TAIYMD) FROM (
    SELECT DISTINCT TAIYMD,SISECD,HEYACD 
	FROM tmp_tenkenjyokyo 
	WHERE SISECD = A.SISECD @tmp_tenkenSIBO 
	AND @heyacd3
	AND TAIYM = A.TAIYM
	) Y
 ) 
 ) ) AS 利用可能数（日）,
(SELECT COUNT(*) FROM (
SELECT DISTINCT TAIYMD, SISECD, HEYACD FROM @tmp_yoyakujyokyo
WHERE DANKAI <> '9'
AND SISECD = A.SISECD
AND @heyacd3
AND TAIYM = A.TAIYM) Z) AS 利用実数（日）,
(SELECT COALESCE(SUM(x.NINZU1+x.NINZU2),0) AS 人数 FROM 
 (select * FROM 
 (select q.*,	
  COALESCE( Case substr(q.siyoub::text, 7, 2)
   when '01' then z.sitei01 when '02' then z.sitei02 when '03' then z.sitei03 when '04' then z.sitei04 when '05' then z.sitei05 
   when '06' then z.sitei06 when '07' then z.sitei07 when '08' then z.sitei08 when '09' then z.sitei09 when '10' then z.sitei10 
   when '11' then z.sitei11 when '12' then z.sitei12 when '13' then z.sitei13 when '14' then z.sitei14 when '15' then z.sitei15 
   when '16' then z.sitei16 when '17' then z.sitei17 when '18' then z.sitei18 when '19' then z.sitei19 when '20' then z.sitei20 
   when '21' then z.sitei21 when '22' then z.sitei22 when '23' then z.sitei23 when '24' then z.sitei24 when '25' then z.sitei25 
   when '26' then z.sitei26 when '27' then z.sitei27 when '28' then z.sitei28 when '29' then z.sitei29 when '30' then z.sitei30 
   else z.sitei31 End , '') As syukubi 
   FROM F_YOYAKUSYOSAI as q 
    LEFT JOIN (SELECT taiym, sisecd, sitei01, sitei02, sitei03, sitei04, sitei05, sitei06, sitei07, sitei08, sitei09, sitei10, 
                                      sitei11, sitei12, sitei13, sitei14, sitei15, sitei16, sitei17, sitei18, sitei19, sitei20, 
 		                              sitei21, sitei22, sitei23, sitei24, sitei25, sitei26, sitei27, sitei28, sitei29, sitei30, sitei31 FROM m_calendar 
              ) z ON substr(q.siyoub::text,1,6) = z.taiym::text and q.sisecd = z.sisecd )
 AS B INNER JOIN F_YOYAKUKYOTU AS C 
ON (B.YRENBN = C.YRENBN) AND (B.YNENDO = C.YNENDO) WHERE @cdankai 
B.SIYOUB/100=A.TAIYM  AND B.TORFLG=0 AND B.SISECD = A.SISECD
AND ((HEYACD>='2003' AND HEYACD<='2007') OR (HEYACD>='3001' AND HEYACD<='3008') OR HEYACD = '0006'))
@SYOSAISQL1
AS 入場者数（人）,
(SELECT COUNT(*) FROM (
SELECT DISTINCT TAIYMD, SISECD, HEYACD FROM @tmp_yoyakujyokyo
WHERE DANKAI <> '9'
AND SISECD = A.SISECD
AND GYOCD = '12'
AND @heyacd3
AND TAIYM = A.TAIYM) Z) AS 財団事業（日）,
(select COUNT(TAIYMD) FROM ( SELECT DISTINCT TAIYMD,SISECD,HEYACD FROM tmp_kadoubi WHERE SISECD = A.SISECD @tmp_tenkenSIBO AND @heyacd3 AND TAIYM = A.TAIYM ) Y  ) * 3 - 
(SELECT COUNT(*) FROM @tmp_yoyakujyokyo
	WHERE SISECD = A.SISECD 
	AND @heyacd3
	AND DANKAI = '9'
	AND TAIYM = A.TAIYM) AS 利用可能数（区分）,
(SELECT COUNT(*) FROM @tmp_yoyakujyokyo
	WHERE SISECD = A.SISECD 
	AND @heyacd3
	AND DANKAI <> '9'
	AND TAIYM = A.TAIYM) AS 利用実数（区分）,
(SELECT COUNT(*) FROM @tmp_yoyakujyokyo
	WHERE SISECD = A.SISECD 
	AND @heyacd3
	AND DANKAI <> '9'
	AND TAIYM = A.TAIYM
	AND GYOCD = '12'
) AS 財団事業（区分）
FROM M_CALENDAR AS A
WHERE A.SISECD = '21'
AND TAIYM >= @taiymStart
AND TAIYM <= @taiymEnd
UNION ALL
SELECT
 4 AS SORTNO, TAIYM,
 SISECD AS 施設コード,
 '研修交流センター　会議室' AS 施設名称,
 MOD(TAIYM,100) || '月' AS 月,
 (((select COUNT(TAIYMD) FROM ( SELECT DISTINCT TAIYMD,SISECD,HEYACD FROM tmp_kadoubi WHERE SISECD = A.SISECD @tmp_tenkenSIBO AND @heyacd4 AND TAIYM = A.TAIYM ) Y  ) -
  (SELECT COUNT(TAIYMD) FROM (
    SELECT DISTINCT TAIYMD,SISECD,HEYACD 
	FROM tmp_tenkenjyokyo 
	WHERE SISECD = A.SISECD @tmp_tenkenSIBO 
	AND @heyacd4
	AND TAIYM = A.TAIYM
	) Y
 ) 
 ) ) AS 利用可能数（日）,
(SELECT COUNT(*) FROM (
SELECT DISTINCT TAIYMD, SISECD, HEYACD FROM @tmp_yoyakujyokyo
WHERE DANKAI <> '9'
AND SISECD = A.SISECD
AND @heyacd4
AND TAIYM = A.TAIYM) Z) AS 利用実数（日）,
(SELECT COALESCE(SUM(x.NINZU1+x.NINZU2),0) AS 人数 FROM 
 (select * FROM 
 (select q.*,	
  COALESCE( Case substr(q.siyoub::text, 7, 2)
   when '01' then z.sitei01 when '02' then z.sitei02 when '03' then z.sitei03 when '04' then z.sitei04 when '05' then z.sitei05 
   when '06' then z.sitei06 when '07' then z.sitei07 when '08' then z.sitei08 when '09' then z.sitei09 when '10' then z.sitei10 
   when '11' then z.sitei11 when '12' then z.sitei12 when '13' then z.sitei13 when '14' then z.sitei14 when '15' then z.sitei15 
   when '16' then z.sitei16 when '17' then z.sitei17 when '18' then z.sitei18 when '19' then z.sitei19 when '20' then z.sitei20 
   when '21' then z.sitei21 when '22' then z.sitei22 when '23' then z.sitei23 when '24' then z.sitei24 when '25' then z.sitei25 
   when '26' then z.sitei26 when '27' then z.sitei27 when '28' then z.sitei28 when '29' then z.sitei29 when '30' then z.sitei30 
   else z.sitei31 End , '') As syukubi 
   FROM F_YOYAKUSYOSAI as q 
    LEFT JOIN (SELECT taiym, sisecd, sitei01, sitei02, sitei03, sitei04, sitei05, sitei06, sitei07, sitei08, sitei09, sitei10, 
                                      sitei11, sitei12, sitei13, sitei14, sitei15, sitei16, sitei17, sitei18, sitei19, sitei20, 
 		                              sitei21, sitei22, sitei23, sitei24, sitei25, sitei26, sitei27, sitei28, sitei29, sitei30, sitei31 FROM m_calendar 
              ) z ON substr(q.siyoub::text,1,6) = z.taiym::text and q.sisecd = z.sisecd )
 AS B INNER JOIN F_YOYAKUKYOTU AS C 
ON (B.YRENBN = C.YRENBN) AND (B.YNENDO = C.YNENDO) WHERE @cdankai 
B.SIYOUB/100=A.TAIYM  AND B.TORFLG=0 AND B.SISECD = A.SISECD
AND ((HEYACD>='4001' AND HEYACD<='4005') OR (HEYACD>='5001' AND HEYACD<='5003')
OR (HEYACD>='6001' AND HEYACD<='6002') OR HEYACD = '0007'))
@SYOSAISQL1
AS 入場者数（人）,
(SELECT COUNT(*) FROM (
SELECT DISTINCT TAIYMD, SISECD, HEYACD FROM @tmp_yoyakujyokyo
WHERE DANKAI <> '9'
AND SISECD = A.SISECD
AND GYOCD = '12'
AND @heyacd4
AND TAIYM = A.TAIYM) Z) AS 財団事業（日）,
(select COUNT(TAIYMD) FROM ( SELECT DISTINCT TAIYMD,SISECD,HEYACD FROM tmp_kadoubi WHERE SISECD = A.SISECD @tmp_tenkenSIBO AND @heyacd4 AND TAIYM = A.TAIYM ) Y  ) * 3 - 
(SELECT COUNT(*) FROM @tmp_yoyakujyokyo
	WHERE SISECD = A.SISECD 
	AND @heyacd4
	AND DANKAI = '9'
	AND TAIYM = A.TAIYM) AS 利用可能数（区分）,
(SELECT COUNT(*) FROM @tmp_yoyakujyokyo
	WHERE SISECD = A.SISECD 
	AND @heyacd4
	AND DANKAI <> '9'
	AND TAIYM = A.TAIYM) AS 利用実数（区分）,
(SELECT COUNT(*) FROM @tmp_yoyakujyokyo
	WHERE SISECD = A.SISECD 
	AND @heyacd4
	AND DANKAI <> '9'
	AND TAIYM = A.TAIYM
	AND GYOCD = '12'
) AS 財団事業（区分）
FROM M_CALENDAR AS A
WHERE A.SISECD = '21'
AND TAIYM >= @taiymStart
AND TAIYM <= @taiymEnd
UNION ALL
SELECT
 5 AS SORTNO, TAIYM, SISECD AS 施設コード,
 '大ホール　大規模/中規模' AS 施設名称,
 MOD(TAIYM,100) || '月' AS 月,
 (((select COUNT(TAIYMD) FROM ( SELECT DISTINCT TAIYMD,SISECD,HEYACD FROM tmp_kadoubi WHERE SISECD = A.SISECD @tmp_tenkenSIBO AND @heyacd5_1 AND TAIYM = A.TAIYM ) Y  ) - 
  (SELECT COUNT(TAIYMD) FROM (
    SELECT DISTINCT TAIYMD,SISECD,HEYACD 
	FROM tmp_tenkenjyokyo 
	WHERE SISECD = A.SISECD @tmp_tenkenSIBO 
	AND @heyacd5_1
	AND TAIYM = A.TAIYM
	) Y
 ) 
 ) ) AS 利用可能数（日）,
(SELECT COUNT(*) FROM (
SELECT DISTINCT TAIYMD, SISECD, HEYACD FROM @tmp_yoyakujyokyo
WHERE DANKAI <> '9'
AND SISECD = A.SISECD
AND @heyacd5_1
AND TAIYM = A.TAIYM) Z) AS 利用実数（日）,
(SELECT COALESCE(SUM(x.NINZU1+x.NINZU2),0) AS 人数 FROM 
 (select * FROM 
 (select q.*,	
  COALESCE( Case substr(q.siyoub::text, 7, 2)
   when '01' then z.sitei01 when '02' then z.sitei02 when '03' then z.sitei03 when '04' then z.sitei04 when '05' then z.sitei05 
   when '06' then z.sitei06 when '07' then z.sitei07 when '08' then z.sitei08 when '09' then z.sitei09 when '10' then z.sitei10 
   when '11' then z.sitei11 when '12' then z.sitei12 when '13' then z.sitei13 when '14' then z.sitei14 when '15' then z.sitei15 
   when '16' then z.sitei16 when '17' then z.sitei17 when '18' then z.sitei18 when '19' then z.sitei19 when '20' then z.sitei20 
   when '21' then z.sitei21 when '22' then z.sitei22 when '23' then z.sitei23 when '24' then z.sitei24 when '25' then z.sitei25 
   when '26' then z.sitei26 when '27' then z.sitei27 when '28' then z.sitei28 when '29' then z.sitei29 when '30' then z.sitei30 
   else z.sitei31 End , '') As syukubi 
   FROM F_YOYAKUSYOSAI as q 
    LEFT JOIN (SELECT taiym, sisecd, sitei01, sitei02, sitei03, sitei04, sitei05, sitei06, sitei07, sitei08, sitei09, sitei10, 
                                      sitei11, sitei12, sitei13, sitei14, sitei15, sitei16, sitei17, sitei18, sitei19, sitei20, 
 		                              sitei21, sitei22, sitei23, sitei24, sitei25, sitei26, sitei27, sitei28, sitei29, sitei30, sitei31 FROM m_calendar 
              ) z ON substr(q.siyoub::text,1,6) = z.taiym::text and q.sisecd = z.sisecd )
 AS B INNER JOIN F_YOYAKUKYOTU AS C 
ON (B.YRENBN = C.YRENBN) AND (B.YNENDO = C.YNENDO) WHERE @cdankai  
B.SIYOUB/100=A.TAIYM  AND B.TORFLG=0 AND B.SISECD = A.SISECD
AND @heyacd5_1)
@SYOSAISQL1
AS 入場者数（人）,
(SELECT COUNT(*) FROM (
SELECT DISTINCT TAIYMD, SISECD, HEYACD FROM @tmp_yoyakujyokyo
WHERE DANKAI <> '9'
AND SISECD = A.SISECD
AND GYOCD = '12'
AND @heyacd5_1
AND TAIYM = A.TAIYM) Z) AS 財団事業（日）,
(select COUNT(TAIYMD) FROM ( SELECT DISTINCT TAIYMD,SISECD,HEYACD FROM tmp_kadoubi WHERE SISECD = A.SISECD @tmp_tenkenSIBO AND @heyacd5_1 AND TAIYM = A.TAIYM ) Y  ) * 3 - 
(SELECT COUNT(*) FROM @tmp_yoyakujyokyo
	WHERE SISECD = A.SISECD 
	AND @heyacd5_1
	AND DANKAI = '9'
	AND TAIYM = A.TAIYM) AS 利用可能数（区分）,
(SELECT COUNT(*) FROM @tmp_yoyakujyokyo
	WHERE SISECD = A.SISECD 
	AND @heyacd5_1
	AND DANKAI <> '9'
	AND TAIYM = A.TAIYM) AS 利用実数（区分）,
(SELECT COUNT(*) FROM @tmp_yoyakujyokyo
	WHERE SISECD = A.SISECD 
	AND @heyacd5_1
	AND DANKAI <> '9'
	AND TAIYM = A.TAIYM
	AND GYOCD = '12'
) AS 財団事業（区分）
FROM M_CALENDAR AS A
WHERE A.SISECD = '02'
AND TAIYM >= @taiymStart
AND TAIYM <= @taiymEnd
UNION ALL
SELECT
 6 AS SORTNO, TAIYM,
 SISECD AS 施設コード,
 '大ホール　リハーサル室' AS 施設名称,
 MOD(TAIYM,100) || '月' AS 月,
 (((select COUNT(TAIYMD) FROM ( SELECT DISTINCT TAIYMD,SISECD,HEYACD FROM tmp_kadoubi WHERE SISECD = A.SISECD @tmp_tenkenSIBO AND @heyacd5_2 AND TAIYM = A.TAIYM ) Y  ) - 
   (SELECT COUNT(TAIYMD) FROM (
    SELECT DISTINCT TAIYMD,SISECD,HEYACD 
	FROM tmp_tenkenjyokyo 
	WHERE SISECD = A.SISECD @tmp_tenkenSIBO 
	AND @heyacd5_2
	AND TAIYM = A.TAIYM
	) Y
 ) 
 ) ) AS 利用可能数（日）,
(SELECT COUNT(*) FROM (
SELECT DISTINCT TAIYMD, SISECD, HEYACD FROM @tmp_yoyakujyokyo
WHERE DANKAI <> '9'
AND SISECD = A.SISECD
AND @heyacd5_2
AND TAIYM = A.TAIYM) Z) AS 利用実数（日）,
(SELECT COALESCE(SUM(x.NINZU1+x.NINZU2),0) AS 人数 FROM 
 (select * FROM 
 (select q.*,	
  COALESCE( Case substr(q.siyoub::text, 7, 2)
   when '01' then z.sitei01 when '02' then z.sitei02 when '03' then z.sitei03 when '04' then z.sitei04 when '05' then z.sitei05 
   when '06' then z.sitei06 when '07' then z.sitei07 when '08' then z.sitei08 when '09' then z.sitei09 when '10' then z.sitei10 
   when '11' then z.sitei11 when '12' then z.sitei12 when '13' then z.sitei13 when '14' then z.sitei14 when '15' then z.sitei15 
   when '16' then z.sitei16 when '17' then z.sitei17 when '18' then z.sitei18 when '19' then z.sitei19 when '20' then z.sitei20 
   when '21' then z.sitei21 when '22' then z.sitei22 when '23' then z.sitei23 when '24' then z.sitei24 when '25' then z.sitei25 
   when '26' then z.sitei26 when '27' then z.sitei27 when '28' then z.sitei28 when '29' then z.sitei29 when '30' then z.sitei30 
   else z.sitei31 End , '') As syukubi 
   FROM F_YOYAKUSYOSAI as q 
    LEFT JOIN (SELECT taiym, sisecd, sitei01, sitei02, sitei03, sitei04, sitei05, sitei06, sitei07, sitei08, sitei09, sitei10, 
                                      sitei11, sitei12, sitei13, sitei14, sitei15, sitei16, sitei17, sitei18, sitei19, sitei20, 
 		                              sitei21, sitei22, sitei23, sitei24, sitei25, sitei26, sitei27, sitei28, sitei29, sitei30, sitei31 FROM m_calendar 
              ) z ON substr(q.siyoub::text,1,6) = z.taiym::text and q.sisecd = z.sisecd )
 AS B INNER JOIN F_YOYAKUKYOTU AS C 
ON (B.YRENBN = C.YRENBN) AND (B.YNENDO = C.YNENDO) WHERE @cdankai 
B.SIYOUB/100=A.TAIYM  AND B.TORFLG=0 AND B.SISECD = A.SISECD
AND @heyacd5_2)
@SYOSAISQL1
AS 入場者数（人）,
(SELECT COUNT(*) FROM (
SELECT DISTINCT TAIYMD, SISECD, HEYACD FROM @tmp_yoyakujyokyo
WHERE DANKAI <> '9'
AND SISECD = A.SISECD
AND GYOCD = '12'
AND @heyacd5_2
AND TAIYM = A.TAIYM) Z) AS 財団事業（日）,
(select COUNT(TAIYMD) FROM ( SELECT DISTINCT TAIYMD,SISECD,HEYACD FROM tmp_kadoubi WHERE SISECD = A.SISECD @tmp_tenkenSIBO AND @heyacd5_2 AND TAIYM = A.TAIYM ) Y  ) * 3 - 
(SELECT COUNT(*) FROM @tmp_yoyakujyokyo
	WHERE SISECD = A.SISECD 
	AND @heyacd5_2
	AND DANKAI = '9'
	AND TAIYM = A.TAIYM) AS 利用可能数（区分）,
(SELECT COUNT(*) FROM @tmp_yoyakujyokyo
	WHERE SISECD = A.SISECD 
	AND @heyacd5_2
	AND DANKAI <> '9'
	AND TAIYM = A.TAIYM) AS 利用実数（区分）,
(SELECT COUNT(*) FROM @tmp_yoyakujyokyo
	WHERE SISECD = A.SISECD 
	AND @heyacd5_2
	AND DANKAI <> '9'
	AND TAIYM = A.TAIYM
	AND GYOCD = '12'
) AS 財団事業（区分）
FROM M_CALENDAR AS A
WHERE A.SISECD = '02'
AND TAIYM >= @taiymStart
AND TAIYM <= @taiymEnd
UNION ALL
SELECT
 7 AS SORTNO, TAIYM,
  SISECD AS 施設コード,
 '中ホール　ホール' AS 施設名称,
 MOD(TAIYM,100) || '月' AS 月,
 (((select COUNT(TAIYMD) FROM ( SELECT DISTINCT TAIYMD,SISECD,HEYACD FROM tmp_kadoubi WHERE SISECD = A.SISECD @tmp_tenkenSIBO AND @heyacd6_1 AND TAIYM = A.TAIYM ) Y  ) - 
   (SELECT COUNT(TAIYMD) FROM (
    SELECT DISTINCT TAIYMD,SISECD,HEYACD 
	FROM tmp_tenkenjyokyo 
	WHERE SISECD = A.SISECD @tmp_tenkenSIBO 
	AND @heyacd6_1
	AND TAIYM = A.TAIYM
	) Y
 ) 
 ) ) AS 利用可能数（日）,
(SELECT COUNT(*) FROM (
SELECT DISTINCT TAIYMD, SISECD, HEYACD FROM @tmp_yoyakujyokyo
WHERE DANKAI <> '9'
AND SISECD = A.SISECD
AND @heyacd6_1
AND TAIYM = A.TAIYM) Z) AS 利用実数（日）,
(SELECT COALESCE(SUM(x.NINZU1+x.NINZU2),0) AS 人数 FROM 
 (select * FROM 
 (select q.*,	
  COALESCE( Case substr(q.siyoub::text, 7, 2)
   when '01' then z.sitei01 when '02' then z.sitei02 when '03' then z.sitei03 when '04' then z.sitei04 when '05' then z.sitei05 
   when '06' then z.sitei06 when '07' then z.sitei07 when '08' then z.sitei08 when '09' then z.sitei09 when '10' then z.sitei10 
   when '11' then z.sitei11 when '12' then z.sitei12 when '13' then z.sitei13 when '14' then z.sitei14 when '15' then z.sitei15 
   when '16' then z.sitei16 when '17' then z.sitei17 when '18' then z.sitei18 when '19' then z.sitei19 when '20' then z.sitei20 
   when '21' then z.sitei21 when '22' then z.sitei22 when '23' then z.sitei23 when '24' then z.sitei24 when '25' then z.sitei25 
   when '26' then z.sitei26 when '27' then z.sitei27 when '28' then z.sitei28 when '29' then z.sitei29 when '30' then z.sitei30 
   else z.sitei31 End , '') As syukubi 
   FROM F_YOYAKUSYOSAI as q 
    LEFT JOIN (SELECT taiym, sisecd, sitei01, sitei02, sitei03, sitei04, sitei05, sitei06, sitei07, sitei08, sitei09, sitei10, 
                                      sitei11, sitei12, sitei13, sitei14, sitei15, sitei16, sitei17, sitei18, sitei19, sitei20, 
 		                              sitei21, sitei22, sitei23, sitei24, sitei25, sitei26, sitei27, sitei28, sitei29, sitei30, sitei31 FROM m_calendar 
              ) z ON substr(q.siyoub::text,1,6) = z.taiym::text and q.sisecd = z.sisecd )
 AS B INNER JOIN F_YOYAKUKYOTU AS C 
ON (B.YRENBN = C.YRENBN) AND (B.YNENDO = C.YNENDO) WHERE @cdankai 
B.SIYOUB/100=A.TAIYM  AND B.TORFLG=0 AND B.SISECD = A.SISECD
AND @heyacd6_1)
@SYOSAISQL1
AS 入場者数（人）,
(SELECT COUNT(*) FROM (
SELECT DISTINCT TAIYMD, SISECD, HEYACD FROM @tmp_yoyakujyokyo
WHERE DANKAI <> '9'
AND SISECD = A.SISECD
AND GYOCD = '12'
AND @heyacd6_1
AND TAIYM = A.TAIYM) Z) AS 財団事業（日）,
(select COUNT(TAIYMD) FROM ( SELECT DISTINCT TAIYMD,SISECD,HEYACD FROM tmp_kadoubi WHERE SISECD = A.SISECD @tmp_tenkenSIBO AND @heyacd6_1 AND TAIYM = A.TAIYM ) Y  ) * 3 - 
(SELECT COUNT(*) FROM @tmp_yoyakujyokyo
	WHERE SISECD = A.SISECD 
	AND @heyacd6_1
	AND DANKAI = '9'
	AND TAIYM = A.TAIYM) AS 利用可能数（区分）,
(SELECT COUNT(*) FROM @tmp_yoyakujyokyo
	WHERE SISECD = A.SISECD 
	AND @heyacd6_1
	AND DANKAI <> '9'
	AND TAIYM = A.TAIYM) AS 利用実数（区分）,
(SELECT COUNT(*) FROM @tmp_yoyakujyokyo
	WHERE SISECD = A.SISECD 
	AND @heyacd6_1
	AND DANKAI <> '9'
	AND TAIYM = A.TAIYM
	AND GYOCD = '12'
) AS 財団事業（区分）
FROM M_CALENDAR AS A
WHERE A.SISECD = '01'
AND TAIYM >= @taiymStart
AND TAIYM <= @taiymEnd
UNION ALL
SELECT
 8 AS SORTNO, TAIYM,
  SISECD AS 施設コード,
 '中ホール　リハーサル室１号室、２号室' AS 施設名称,
 MOD(TAIYM,100) || '月' AS 月,
 (((select COUNT(TAIYMD) FROM ( SELECT DISTINCT TAIYMD,SISECD,HEYACD FROM tmp_kadoubi WHERE SISECD = A.SISECD @tmp_tenkenSIBO AND @heyacd6_2 AND TAIYM = A.TAIYM ) Y  ) - 
   (SELECT COUNT(TAIYMD) FROM (
    SELECT DISTINCT TAIYMD,SISECD,HEYACD 
	FROM tmp_tenkenjyokyo 
	WHERE SISECD = A.SISECD @tmp_tenkenSIBO 
	AND @heyacd6_2
	AND TAIYM = A.TAIYM
	) Y
 ) 
 ) ) AS 利用可能数（日）,
(SELECT COUNT(*) FROM (
SELECT DISTINCT TAIYMD, SISECD, HEYACD FROM @tmp_yoyakujyokyo
WHERE DANKAI <> '9'
AND SISECD = A.SISECD
AND @heyacd6_2
AND TAIYM = A.TAIYM) Z) AS 利用実数（日）,
(SELECT COALESCE(SUM(x.NINZU1+x.NINZU2),0) AS 人数 FROM 
 (select * FROM 
 (select q.*,	
  COALESCE( Case substr(q.siyoub::text, 7, 2)
   when '01' then z.sitei01 when '02' then z.sitei02 when '03' then z.sitei03 when '04' then z.sitei04 when '05' then z.sitei05 
   when '06' then z.sitei06 when '07' then z.sitei07 when '08' then z.sitei08 when '09' then z.sitei09 when '10' then z.sitei10 
   when '11' then z.sitei11 when '12' then z.sitei12 when '13' then z.sitei13 when '14' then z.sitei14 when '15' then z.sitei15 
   when '16' then z.sitei16 when '17' then z.sitei17 when '18' then z.sitei18 when '19' then z.sitei19 when '20' then z.sitei20 
   when '21' then z.sitei21 when '22' then z.sitei22 when '23' then z.sitei23 when '24' then z.sitei24 when '25' then z.sitei25 
   when '26' then z.sitei26 when '27' then z.sitei27 when '28' then z.sitei28 when '29' then z.sitei29 when '30' then z.sitei30 
   else z.sitei31 End , '') As syukubi 
   FROM F_YOYAKUSYOSAI as q 
    LEFT JOIN (SELECT taiym, sisecd, sitei01, sitei02, sitei03, sitei04, sitei05, sitei06, sitei07, sitei08, sitei09, sitei10, 
                                      sitei11, sitei12, sitei13, sitei14, sitei15, sitei16, sitei17, sitei18, sitei19, sitei20, 
 		                              sitei21, sitei22, sitei23, sitei24, sitei25, sitei26, sitei27, sitei28, sitei29, sitei30, sitei31 FROM m_calendar 
              ) z ON substr(q.siyoub::text,1,6) = z.taiym::text and q.sisecd = z.sisecd )
 AS B INNER JOIN F_YOYAKUKYOTU AS C 
ON (B.YRENBN = C.YRENBN) AND (B.YNENDO = C.YNENDO) WHERE @cdankai 
B.SIYOUB/100=A.TAIYM  AND B.TORFLG=0 AND B.SISECD = A.SISECD
AND @heyacd6_2)
@SYOSAISQL1
AS 入場者数（人）,
(SELECT COUNT(*) FROM (
SELECT DISTINCT TAIYMD, SISECD, HEYACD FROM @tmp_yoyakujyokyo
WHERE DANKAI <> '9'
AND SISECD = A.SISECD
AND GYOCD = '12'
AND @heyacd6_2
AND TAIYM = A.TAIYM) Z) AS 財団事業（日）,
(select COUNT(TAIYMD) FROM ( SELECT DISTINCT TAIYMD,SISECD,HEYACD FROM tmp_kadoubi WHERE SISECD = A.SISECD @tmp_tenkenSIBO AND @heyacd6_2 AND TAIYM = A.TAIYM ) Y  ) * 3 - 
(SELECT COUNT(*) FROM @tmp_yoyakujyokyo
	WHERE SISECD = A.SISECD 
	AND @heyacd6_2
	AND DANKAI = '9'
	AND TAIYM = A.TAIYM) AS 利用可能数（区分）,
(SELECT COUNT(*) FROM @tmp_yoyakujyokyo
	WHERE SISECD = A.SISECD 
	AND @heyacd6_2
	AND DANKAI <> '9'
	AND TAIYM = A.TAIYM) AS 利用実数（区分）,
(SELECT COUNT(*) FROM @tmp_yoyakujyokyo
	WHERE SISECD = A.SISECD 
	AND @heyacd6_2
	AND DANKAI <> '9'
	AND TAIYM = A.TAIYM
	AND GYOCD = '12'
) AS 財団事業（区分）
FROM M_CALENDAR AS A
WHERE A.SISECD = '01'
AND TAIYM >= @taiymStart
AND TAIYM <= @taiymEnd
UNION ALL
SELECT
 9 AS SORTNO, TAIYM,
  SISECD AS 施設コード,
 '展示イベントホール  展示第１ブロック' AS 施設名称,
 MOD(TAIYM,100) || '月' AS 月,
 (((select COUNT(TAIYMD) FROM ( SELECT DISTINCT TAIYMD,SISECD,HEYACD FROM tmp_kadoubi WHERE SISECD = A.SISECD @tmp_tenkenSIBO AND @heyacd7_1 AND TAIYM = A.TAIYM ) Y  ) - 
   (SELECT COUNT(TAIYMD) FROM (
    SELECT DISTINCT TAIYMD,SISECD,HEYACD 
	FROM tmp_tenkenjyokyo 
	WHERE SISECD = A.SISECD @tmp_tenkenSIBO 
	AND @heyacd7_1
	AND TAIYM = A.TAIYM
	) Y
 ) 
 ) ) AS 利用可能数（日）,
(SELECT COUNT(*) FROM (
SELECT DISTINCT TAIYMD, SISECD, HEYACD FROM @tmp_yoyakujyokyo
WHERE DANKAI <> '9'
AND SISECD = A.SISECD
AND @heyacd7_1
AND TAIYM = A.TAIYM) Z) AS 利用実数（日）,
(SELECT COALESCE(SUM(x.NINZU1+x.NINZU2),0) AS 人数 FROM 
 (select * FROM 
 (select q.*,	
  COALESCE( Case substr(q.siyoub::text, 7, 2)
   when '01' then z.sitei01 when '02' then z.sitei02 when '03' then z.sitei03 when '04' then z.sitei04 when '05' then z.sitei05 
   when '06' then z.sitei06 when '07' then z.sitei07 when '08' then z.sitei08 when '09' then z.sitei09 when '10' then z.sitei10 
   when '11' then z.sitei11 when '12' then z.sitei12 when '13' then z.sitei13 when '14' then z.sitei14 when '15' then z.sitei15 
   when '16' then z.sitei16 when '17' then z.sitei17 when '18' then z.sitei18 when '19' then z.sitei19 when '20' then z.sitei20 
   when '21' then z.sitei21 when '22' then z.sitei22 when '23' then z.sitei23 when '24' then z.sitei24 when '25' then z.sitei25 
   when '26' then z.sitei26 when '27' then z.sitei27 when '28' then z.sitei28 when '29' then z.sitei29 when '30' then z.sitei30 
   else z.sitei31 End , '') As syukubi 
   FROM F_YOYAKUSYOSAI as q 
    LEFT JOIN (SELECT taiym, sisecd, sitei01, sitei02, sitei03, sitei04, sitei05, sitei06, sitei07, sitei08, sitei09, sitei10, 
                                      sitei11, sitei12, sitei13, sitei14, sitei15, sitei16, sitei17, sitei18, sitei19, sitei20, 
 		                              sitei21, sitei22, sitei23, sitei24, sitei25, sitei26, sitei27, sitei28, sitei29, sitei30, sitei31 FROM m_calendar 
              ) z ON substr(q.siyoub::text,1,6) = z.taiym::text and q.sisecd = z.sisecd )
 AS B INNER JOIN F_YOYAKUKYOTU AS C 
ON (B.YRENBN = C.YRENBN) AND (B.YNENDO = C.YNENDO) WHERE @cdankai
B.SIYOUB/100=A.TAIYM  AND B.TORFLG=0 AND B.SISECD = A.SISECD
AND @heyacd7_1)
@SYOSAISQL1
AS 入場者数（人）,
(SELECT COUNT(*) FROM (
SELECT DISTINCT TAIYMD, SISECD, HEYACD FROM @tmp_yoyakujyokyo
WHERE DANKAI <> '9'
AND SISECD = A.SISECD
AND GYOCD = '12'
AND @heyacd7_1
AND TAIYM = A.TAIYM) Z) AS 財団事業（日）,
(select COUNT(TAIYMD) FROM ( SELECT DISTINCT TAIYMD,SISECD,HEYACD FROM tmp_kadoubi WHERE SISECD = A.SISECD @tmp_tenkenSIBO AND @heyacd7_1 AND TAIYM = A.TAIYM ) Y  ) * 3 - 
(SELECT COUNT(*) FROM @tmp_yoyakujyokyo
	WHERE SISECD = A.SISECD 
	AND @heyacd7_1
	AND DANKAI = '9'
	AND TAIYM = A.TAIYM) AS 利用可能数（区分）,
(SELECT COUNT(*) FROM @tmp_yoyakujyokyo
	WHERE SISECD = A.SISECD 
	AND @heyacd7_1
	AND DANKAI <> '9'
	AND TAIYM = A.TAIYM) AS 利用実数（区分）,
(SELECT COUNT(*) FROM @tmp_yoyakujyokyo
	WHERE SISECD = A.SISECD 
	AND @heyacd7_1
	AND DANKAI <> '9'
	AND TAIYM = A.TAIYM
	AND GYOCD = '12'
) AS 財団事業（区分）
FROM M_CALENDAR AS A
WHERE A.SISECD = '11'
AND TAIYM >= @taiymStart
AND TAIYM <= @taiymEnd
UNION ALL
SELECT
 10 AS SORTNO, TAIYM,
  SISECD AS 施設コード,
 '展示イベントホール  展示第２ブロック' AS 施設名称,
 MOD(TAIYM,100) || '月' AS 月,
 (((select COUNT(TAIYMD) FROM ( SELECT DISTINCT TAIYMD,SISECD,HEYACD FROM tmp_kadoubi WHERE SISECD = A.SISECD @tmp_tenkenSIBO AND @heyacd7_2 AND TAIYM = A.TAIYM ) Y  ) - 
   (SELECT COUNT(TAIYMD) FROM (
    SELECT DISTINCT TAIYMD,SISECD,HEYACD 
	FROM tmp_tenkenjyokyo 
	WHERE SISECD = A.SISECD @tmp_tenkenSIBO 
	AND @heyacd7_2
	AND TAIYM = A.TAIYM
	) Y
 ) 
 ) ) AS 利用可能数（日）,
(SELECT COUNT(*) FROM (
SELECT DISTINCT TAIYMD, SISECD, HEYACD FROM @tmp_yoyakujyokyo
WHERE DANKAI <> '9'
AND SISECD = A.SISECD
AND @heyacd7_2
AND TAIYM = A.TAIYM) Z) AS 利用実数（日）,
(SELECT COALESCE(SUM(x.NINZU1+x.NINZU2),0) AS 人数 FROM 
 (select * FROM 
 (select q.*,	
  COALESCE( Case substr(q.siyoub::text, 7, 2)
   when '01' then z.sitei01 when '02' then z.sitei02 when '03' then z.sitei03 when '04' then z.sitei04 when '05' then z.sitei05 
   when '06' then z.sitei06 when '07' then z.sitei07 when '08' then z.sitei08 when '09' then z.sitei09 when '10' then z.sitei10 
   when '11' then z.sitei11 when '12' then z.sitei12 when '13' then z.sitei13 when '14' then z.sitei14 when '15' then z.sitei15 
   when '16' then z.sitei16 when '17' then z.sitei17 when '18' then z.sitei18 when '19' then z.sitei19 when '20' then z.sitei20 
   when '21' then z.sitei21 when '22' then z.sitei22 when '23' then z.sitei23 when '24' then z.sitei24 when '25' then z.sitei25 
   when '26' then z.sitei26 when '27' then z.sitei27 when '28' then z.sitei28 when '29' then z.sitei29 when '30' then z.sitei30 
   else z.sitei31 End , '') As syukubi 
   FROM F_YOYAKUSYOSAI as q 
    LEFT JOIN (SELECT taiym, sisecd, sitei01, sitei02, sitei03, sitei04, sitei05, sitei06, sitei07, sitei08, sitei09, sitei10, 
                                      sitei11, sitei12, sitei13, sitei14, sitei15, sitei16, sitei17, sitei18, sitei19, sitei20, 
 		                              sitei21, sitei22, sitei23, sitei24, sitei25, sitei26, sitei27, sitei28, sitei29, sitei30, sitei31 FROM m_calendar 
              ) z ON substr(q.siyoub::text,1,6) = z.taiym::text and q.sisecd = z.sisecd )
 AS B INNER JOIN F_YOYAKUKYOTU AS C 
ON (B.YRENBN = C.YRENBN) AND (B.YNENDO = C.YNENDO) WHERE @cdankai
B.SIYOUB/100=A.TAIYM  AND B.TORFLG=0 AND B.SISECD = A.SISECD
AND @heyacd7_2)
@SYOSAISQL1
AS 入場者数（人）,
(SELECT COUNT(*) FROM (
SELECT DISTINCT TAIYMD, SISECD, HEYACD FROM @tmp_yoyakujyokyo
WHERE DANKAI <> '9'
AND SISECD = A.SISECD
AND GYOCD = '12'
AND @heyacd7_2
AND TAIYM = A.TAIYM) Z) AS 財団事業（日）,
(select COUNT(TAIYMD) FROM ( SELECT DISTINCT TAIYMD,SISECD,HEYACD FROM tmp_kadoubi WHERE SISECD = A.SISECD @tmp_tenkenSIBO AND @heyacd7_2 AND TAIYM = A.TAIYM ) Y  ) * 3 - 
(SELECT COUNT(*) FROM @tmp_yoyakujyokyo
	WHERE SISECD = A.SISECD 
	AND @heyacd7_2
	AND DANKAI = '9'
	AND TAIYM = A.TAIYM) AS 利用可能数（区分）,
(SELECT COUNT(*) FROM @tmp_yoyakujyokyo
	WHERE SISECD = A.SISECD 
	AND @heyacd7_2
	AND DANKAI <> '9'
	AND TAIYM = A.TAIYM) AS 利用実数（区分）,
(SELECT COUNT(*) FROM @tmp_yoyakujyokyo
	WHERE SISECD = A.SISECD 
	AND @heyacd7_2
	AND DANKAI <> '9'
	AND TAIYM = A.TAIYM
	AND GYOCD = '12'
) AS 財団事業（区分）
FROM M_CALENDAR AS A
WHERE A.SISECD = '11'
AND TAIYM >= @taiymStart
AND TAIYM <= @taiymEnd
UNION ALL
SELECT
 11 AS SORTNO, TAIYM,
  SISECD AS 施設コード,
 '展示イベントホール  展示第３ブロック' AS 施設名称,
 MOD(TAIYM,100) || '月' AS 月,
 (((select COUNT(TAIYMD) FROM ( SELECT DISTINCT TAIYMD,SISECD,HEYACD FROM tmp_kadoubi WHERE SISECD = A.SISECD @tmp_tenkenSIBO AND @heyacd7_3 AND TAIYM = A.TAIYM ) Y  ) - 
   (SELECT COUNT(TAIYMD) FROM (
    SELECT DISTINCT TAIYMD,SISECD,HEYACD 
	FROM tmp_tenkenjyokyo 
	WHERE SISECD = A.SISECD @tmp_tenkenSIBO 
	AND @heyacd7_3
	AND TAIYM = A.TAIYM
	) Y
 ) 
 ) ) AS 利用可能数（日）,
(SELECT COUNT(*) FROM (
SELECT DISTINCT TAIYMD FROM @tmp_yoyakujyokyo
WHERE DANKAI <> '9'
AND SISECD = A.SISECD
AND @heyacd7_3
AND TAIYM = A.TAIYM) Z) AS 利用実数（日）,
(SELECT COALESCE(SUM(x.NINZU1+x.NINZU2),0) AS 人数 FROM 
 (select * FROM 
 (select q.*,	
  COALESCE( Case substr(q.siyoub::text, 7, 2)
   when '01' then z.sitei01 when '02' then z.sitei02 when '03' then z.sitei03 when '04' then z.sitei04 when '05' then z.sitei05 
   when '06' then z.sitei06 when '07' then z.sitei07 when '08' then z.sitei08 when '09' then z.sitei09 when '10' then z.sitei10 
   when '11' then z.sitei11 when '12' then z.sitei12 when '13' then z.sitei13 when '14' then z.sitei14 when '15' then z.sitei15 
   when '16' then z.sitei16 when '17' then z.sitei17 when '18' then z.sitei18 when '19' then z.sitei19 when '20' then z.sitei20 
   when '21' then z.sitei21 when '22' then z.sitei22 when '23' then z.sitei23 when '24' then z.sitei24 when '25' then z.sitei25 
   when '26' then z.sitei26 when '27' then z.sitei27 when '28' then z.sitei28 when '29' then z.sitei29 when '30' then z.sitei30 
   else z.sitei31 End , '') As syukubi 
   FROM F_YOYAKUSYOSAI as q 
    LEFT JOIN (SELECT taiym, sisecd, sitei01, sitei02, sitei03, sitei04, sitei05, sitei06, sitei07, sitei08, sitei09, sitei10, 
                                      sitei11, sitei12, sitei13, sitei14, sitei15, sitei16, sitei17, sitei18, sitei19, sitei20, 
 		                              sitei21, sitei22, sitei23, sitei24, sitei25, sitei26, sitei27, sitei28, sitei29, sitei30, sitei31 FROM m_calendar 
              ) z ON substr(q.siyoub::text,1,6) = z.taiym::text and q.sisecd = z.sisecd )
 AS B INNER JOIN F_YOYAKUKYOTU AS C 
ON (B.YRENBN = C.YRENBN) AND (B.YNENDO = C.YNENDO) WHERE @cdankai 
B.SIYOUB/100=A.TAIYM  AND B.TORFLG=0 AND B.SISECD = A.SISECD
AND @heyacd7_3)
@SYOSAISQL1
AS 入場者数（人）,
(SELECT COUNT(*) FROM (
SELECT DISTINCT TAIYMD FROM @tmp_yoyakujyokyo
WHERE DANKAI <> '9'
AND SISECD = A.SISECD
AND GYOCD = '12'
AND @heyacd7_3
AND TAIYM = A.TAIYM) Z) AS 財団事業（日）,
(select COUNT(TAIYMD) FROM ( SELECT DISTINCT TAIYMD,SISECD,HEYACD FROM tmp_kadoubi WHERE SISECD = A.SISECD @tmp_tenkenSIBO AND @heyacd7_3 AND TAIYM = A.TAIYM ) Y  ) * 3 - 
(SELECT COUNT(*) FROM @tmp_yoyakujyokyo
	WHERE SISECD = A.SISECD 
	AND @heyacd7_3
	AND DANKAI = '9'
	AND TAIYM = A.TAIYM) AS 利用可能数（区分）,
(SELECT COUNT(*) FROM @tmp_yoyakujyokyo
	WHERE SISECD = A.SISECD 
	AND @heyacd7_3
	AND DANKAI <> '9'
	AND TAIYM = A.TAIYM) AS 利用実数（区分）,
(SELECT COUNT(*) FROM @tmp_yoyakujyokyo
	WHERE SISECD = A.SISECD 
	AND @heyacd7_3
	AND DANKAI <> '9'
	AND TAIYM = A.TAIYM
	AND GYOCD = '12'
) AS 財団事業（区分）
FROM M_CALENDAR AS A
WHERE A.SISECD = '11'
AND TAIYM >= @taiymStart
AND TAIYM <= @taiymEnd
UNION ALL
SELECT
 12 AS SORTNO, TAIYM,
  SISECD AS 施設コード,
 '展示イベントホール  展示全ブロック' AS 施設名称,
 MOD(TAIYM,100) || '月' AS 月,
 (select COUNT(TAIYMD) FROM ( SELECT DISTINCT TAIYMD,SISECD FROM tmp_kadoubi WHERE SISECD = A.SISECD @tmp_tenkenSIBO AND @heyacd7_4 AND TAIYM = A.TAIYM ) Y  ) - 
(select count(*) as siyoufukacnt from (
select taiymd,count(heyacd) as cnt from tmp_tenkenjyokyo
where sisecd = '11' @tmp_tenkenSIBO 
and @heyacd7_4
and taiym = A.TAIYM
group by taiymd) Y
where Y.cnt = 3)
AS 利用可能数（日）,
 (select count(*) FROM (
   select distinct taiymd from @tmp_yoyakujyokyo
   where sisecd = A.SISECD
   and @heyacd7_4
   and dankai <> '9'
   and taiym = A.TAIYM) XX
 ) AS 利用実数（日）,
(SELECT COALESCE(SUM(x.NINZU1+x.NINZU2),0) AS 人数 FROM 
 (select * FROM 
 (select q.*,	
  COALESCE( Case substr(q.siyoub::text, 7, 2)
   when '01' then z.sitei01 when '02' then z.sitei02 when '03' then z.sitei03 when '04' then z.sitei04 when '05' then z.sitei05 
   when '06' then z.sitei06 when '07' then z.sitei07 when '08' then z.sitei08 when '09' then z.sitei09 when '10' then z.sitei10 
   when '11' then z.sitei11 when '12' then z.sitei12 when '13' then z.sitei13 when '14' then z.sitei14 when '15' then z.sitei15 
   when '16' then z.sitei16 when '17' then z.sitei17 when '18' then z.sitei18 when '19' then z.sitei19 when '20' then z.sitei20 
   when '21' then z.sitei21 when '22' then z.sitei22 when '23' then z.sitei23 when '24' then z.sitei24 when '25' then z.sitei25 
   when '26' then z.sitei26 when '27' then z.sitei27 when '28' then z.sitei28 when '29' then z.sitei29 when '30' then z.sitei30 
   else z.sitei31 End , '') As syukubi 
   FROM F_YOYAKUSYOSAI as q 
    LEFT JOIN (SELECT taiym, sisecd, sitei01, sitei02, sitei03, sitei04, sitei05, sitei06, sitei07, sitei08, sitei09, sitei10, 
                                      sitei11, sitei12, sitei13, sitei14, sitei15, sitei16, sitei17, sitei18, sitei19, sitei20, 
 		                              sitei21, sitei22, sitei23, sitei24, sitei25, sitei26, sitei27, sitei28, sitei29, sitei30, sitei31 FROM m_calendar 
              ) z ON substr(q.siyoub::text,1,6) = z.taiym::text and q.sisecd = z.sisecd )
 AS B INNER JOIN F_YOYAKUKYOTU AS C 
ON (B.YRENBN = C.YRENBN) AND (B.YNENDO = C.YNENDO) WHERE @cdankai
B.SIYOUB/100=A.TAIYM  AND B.TORFLG=0 AND B.SISECD = A.SISECD
AND (HEYACD='1002' OR HEYACD='1003' OR HEYACD='1004' 
OR HEYACD = '1001' OR HEYACD = '1005' OR HEYACD = '1006'))
@SYOSAISQL1
AS 入場者数（人）,
(SELECT COUNT(*) FROM (
SELECT DISTINCT TAIYMD FROM @tmp_yoyakujyokyo
WHERE DANKAI <> '9'
AND SISECD = A.SISECD
AND GYOCD = '12'
AND @heyacd7_4
AND TAIYM = A.TAIYM) Z) AS 財団事業（日）,
(select count(*) as siyoufukacnt from @tmp_tenjicnt
where ( dankai = 0 or dankai = 2 ) AND TAIYM = A.TAIYM @tmp_tenkenSIBO ) AS 利用可能数（区分）,
(select count(*) as siyoufukacnt from @tmp_tenjicnt 
where dankai = 2 AND TAIYM = A.TAIYM @tmp_tenkenSIBO ) AS 利用実数（区分）,
(SELECT COUNT(*) FROM ( SELECT DISTINCT TAIYM,TAIYMD,SISECD,APN FROM  @tmp_yoyakujyokyo  
					     WHERE GYOCD = '12' AND DANKAI <> '9' AND @heyacd7_4 ) vy
	WHERE SISECD = A.SISECD 	
	AND TAIYM = A.TAIYM
) AS 財団事業（区分）
FROM M_CALENDAR AS A
WHERE A.SISECD = '11'
AND TAIYM >= @taiymStart
AND TAIYM <= @taiymEnd
) AS A
ORDER BY A.SORTNO,A.TAIYM
