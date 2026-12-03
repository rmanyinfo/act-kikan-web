-- 現行 Act.Yoyaku.YoyakuSyokai の Resources/f_yoyaku_ReadYDN.sql のコピー（2026-12-03 古屋さん依頼「予約の残り No.12 予約照会」）
-- @名前 は No012YoyakuSyokaiRepository でバインド付きの条件に置き換える（現行は文字列で埋めていた）
(SELECT
    *
FROM
    (select
x.予約番号,
x.枝番,
x.使用日,
x.曜日,
x.連絡者名,
x.催物名,
x.開始日,
x.終了日,
x.顧客名,
x.使用施設,
x.使用部屋,
x.請求状態,
x.仮予約締日,
x.予約段階,
x.予約担当者,
x.取消FLG
from
(select
rank() over(partition by trim(to_char(f_yoyakukyotu.ynendo, '00'))||trim(to_char(f_yoyakukyotu.yrenbn, '00000')) order by f_yoyakusyosai.yoyeda ) as rk,
  trim(to_char(f_yoyakukyotu.ynendo, '00'))||trim(to_char(f_yoyakukyotu.yrenbn, '00000')) AS 予約番号, 
  f_yoyakusyosai.yoyeda as 枝番, 
  overlay(overlay(Trim(to_char(f_yoyakusyosai.siyoub, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 使用日, 
  (ARRAY['日','月','火','水','木','金','土'])[EXTRACT(DOW FROM to_timestamp(to_char(f_yoyakusyosai.siyoub, '00000000'), 'YYYYMMDD'))+1] as 曜日, 
  f_yoyakukyotu.renkj AS 連絡者名, 
  CASE WHEN f_yoyakukyotu.daitel = @TELNUM THEN f_yoyakukyotu.daitel
	   WHEN f_yoyakukyotu.daifax = @TELNUM THEN f_yoyakukyotu.daifax 
	   WHEN f_yoyakukyotu.rentel = @TELNUM THEN f_yoyakukyotu.rentel 
	   WHEN f_yoyakukyotu.renfax = @TELNUM THEN f_yoyakukyotu.renfax 
	   WHEN f_yoyakukyotu.renkei = @TELNUM THEN f_yoyakukyotu.renkei
	   ELSE f_yoyakukyotu.rentel END 電話番号,
  f_yoyakukyotu.moyonm AS 催物名, 
  overlay(overlay(Trim(to_char(f_yoyakukyotu.staymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 開始日, 
  overlay(overlay(Trim(to_char(f_yoyakukyotu.endymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 終了日, 
  f_yoyakukyotu.kokkj AS 顧客名, 
  m_shisetu.sisenm AS 使用施設, 
  m_heya.heyanm AS 使用部屋, 
  seisyu.nihong AS 請求状態, 
  overlay(overlay(Trim(to_char(f_yoyakukyotu.kysymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 仮予約締日, 
  CASE WHEN f_yoyakukyotu.dankai = '1' THEN 
            CASE WHEN f_yoyakukyotu.kypymd = 0 Then
	             '引合い'
	        ELSE
	             '仮予約'
	        END
       WHEN f_yoyakukyotu.dankai = '2' THEN 
            CASE WHEN f_yoyakukyotu.jigyob = 0 Then
	             '事業計'
	        ELSE
                 CASE WHEN f_yoyakukyotu.jkcflg = 0 Then
	                  '計到待'
	             ELSE
                      CASE WHEN f_yoyakukyotu.jksflg = 0 Then
	                       '計決中'
	                  ELSE
	                       '計決済'
	                  END
	             END
	        END
       WHEN f_yoyakukyotu.dankai = '3' THEN 
                CASE WHEN f_yoyakukyotu.sinseb = 0 Then
	             '申請書'
                ELSE
                     CASE WHEN f_yoyakukyotu.ymcflg = 0 Then
                          '申到待'
                     ELSE
                          CASE WHEN f_yoyakukyotu.ymsflg = 0 Then
                               '申決中'
                          ELSE
                               '申決済'
                          END
                     END
               END
	   WHEN f_yoyakukyotu.dankai = '4' THEN '本予約'
	   WHEN f_yoyakukyotu.dankai = '5' THEN 'イベ済'
	   WHEN f_yoyakukyotu.dankai = '7' THEN '取消'
	   WHEN f_yoyakukyotu.dankai = '8' THEN 'キャ待'
	   WHEN f_yoyakukyotu.dankai = '9' THEN '点検'
	   WHEN f_yoyakukyotu.dankai = 'A' THEN 'その他'
	   WHEN f_yoyakukyotu.dankai = 'M' THEN '見積'
	   WHEN f_yoyakukyotu.dankai = 'H' THEN '弾込'
       ELSE '' 
  END  予約段階, 
  CASE WHEN f_yoyakukyotu.tantcd2 = 0  
       Then tanto1.nihong 
       ELSE tanto1.nihong || ' / ' || tanto2.nihong
  END AS 予約担当者, 
  f_yoyakusyosai.torflg AS 取消FLG 
FROM 
  f_yoyakukyotu
LEFT JOIN
  f_yoyakusyosai ON 
  f_yoyakukyotu.ynendo = f_yoyakusyosai.ynendo AND 
  f_yoyakukyotu.yrenbn = f_yoyakusyosai.yrenbn 
LEFT JOIN
  m_shisetu ON
  f_yoyakusyosai.sisecd = m_shisetu.sisecd 
LEFT JOIN
  m_heya ON
  f_yoyakusyosai.sisecd = m_heya.sisecd AND
  f_yoyakusyosai.heyacd = m_heya.heyacd
LEFT JOIN
  m_code as tanto1 ON
  f_yoyakukyotu.tantcd1 = to_number(tanto1.cd,'00000') AND
  tanto1.cdsyu = 'OPECD'
LEFT JOIN
  m_code as tanto2 ON
  f_yoyakukyotu.tantcd2= to_number(tanto2.cd, '00000')  AND
  tanto2.cdsyu = 'OPECD'
LEFT JOIN
  m_code as moku ON
  f_yoyakukyotu.mokucd = to_number(moku.cd, '00') AND
  moku.cdsyu = 'MOKUCD'
LEFT JOIN
  m_code as seisyu ON
  f_yoyakukyotu.seiinf = seisyu.cd AND
  seisyu.cdsyu = 'SEISYU'
WHERE 
  1 = 1 AND f_yoyakukyotu.dankai <> '7' and f_yoyakusyosai.torflg = 0 
  @KOKCD
  @KOKNM
  @TELNM
  @RENNM
  @SAIJI
  @USEDAY
  @ENDDAY
  @KYSYMD
  @WARIFLG
  @WEBFLG
  @USENFLG
  @TEKIFLG
  @TANTO
  @SHISETU
  @HEYA
  @MOKUTEKI 
  @NAIYO 
  @USEN 
  @GENMEN 
  @CAN 
  @NET 
  @KKG 
  @TOKKIJK 
 ) as x
where rk=1
) as x5
)
UNION ALL
(SELECT
    *
FROM
    (select
x2.予約番号,
x2.枝番,
x2.使用日,
x2.曜日,
x2.連絡者名,
x2.催物名,
x2.開始日,
x2.終了日,
x2.顧客名,
x2.使用施設,
x2.使用部屋,
x2.請求状態,
x2.仮予約締日,
x2.予約段階,
x2.予約担当者,
x2.取消FLG
from
(select
rank() over(partition by trim(to_char(f_yoyakukyotu.ynendo, '00'))||trim(to_char(f_yoyakukyotu.yrenbn, '00000')) order by f_yoyakusyosai.yoyeda ) as rk,
  trim(to_char(f_yoyakukyotu.ynendo, '00'))||trim(to_char(f_yoyakukyotu.yrenbn, '00000')) AS 予約番号, 
  f_yoyakusyosai.yoyeda as 枝番, 
  overlay(overlay(Trim(to_char(f_yoyakusyosai.siyoub, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 使用日, 
  (ARRAY['日','月','火','水','木','金','土'])[EXTRACT(DOW FROM to_timestamp(to_char(f_yoyakusyosai.siyoub, '00000000'), 'YYYYMMDD'))+1] as 曜日, 
  f_yoyakukyotu.renkj AS 連絡者名, 
  CASE WHEN f_yoyakukyotu.daitel = @TELNUM THEN f_yoyakukyotu.daitel
	   WHEN f_yoyakukyotu.daifax = @TELNUM THEN f_yoyakukyotu.daifax 
	   WHEN f_yoyakukyotu.rentel = @TELNUM THEN f_yoyakukyotu.rentel 
	   WHEN f_yoyakukyotu.renfax = @TELNUM THEN f_yoyakukyotu.renfax 
	   WHEN f_yoyakukyotu.renkei = @TELNUM THEN f_yoyakukyotu.renkei
	   ELSE f_yoyakukyotu.rentel END 電話番号,
  f_yoyakukyotu.moyonm AS 催物名, 
  overlay(overlay(Trim(to_char(f_yoyakukyotu.staymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 開始日, 
  overlay(overlay(Trim(to_char(f_yoyakukyotu.endymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 終了日, 
  f_yoyakukyotu.kokkj AS 顧客名, 
  m_shisetu.sisenm AS 使用施設, 
  m_heya.heyanm AS 使用部屋, 
  seisyu.nihong AS 請求状態, 
  overlay(overlay(Trim(to_char(f_yoyakukyotu.kysymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 仮予約締日, 
  CASE WHEN f_yoyakukyotu.dankai = '1' THEN 
            CASE WHEN f_yoyakukyotu.kypymd = 0 Then
	             '引合い'
	        ELSE
	             '仮予約'
	        END
       WHEN f_yoyakukyotu.dankai = '2' THEN 
            CASE WHEN f_yoyakukyotu.jigyob = 0 Then
	             '事業計'
	        ELSE
                 CASE WHEN f_yoyakukyotu.jkcflg = 0 Then
	                  '計到待'
	             ELSE
                      CASE WHEN f_yoyakukyotu.jksflg = 0 Then
	                       '計決中'
	                  ELSE
	                       '計決済'
	                  END
	             END
	        END
       WHEN f_yoyakukyotu.dankai = '3' THEN 
                CASE WHEN f_yoyakukyotu.sinseb = 0 Then
	             '申請書'
                ELSE
                     CASE WHEN f_yoyakukyotu.ymcflg = 0 Then
                          '申到待'
                     ELSE
                          CASE WHEN f_yoyakukyotu.ymsflg = 0 Then
                               '申決中'
                          ELSE
                               '申決済'
                          END
                     END
               END
	   WHEN f_yoyakukyotu.dankai = '4' THEN '本予約'
	   WHEN f_yoyakukyotu.dankai = '5' THEN 'イベ済'
	   WHEN f_yoyakukyotu.dankai = '7' THEN '取消'
	   WHEN f_yoyakukyotu.dankai = '8' THEN 'キャ待'
	   WHEN f_yoyakukyotu.dankai = '9' THEN '点検'
	   WHEN f_yoyakukyotu.dankai = 'A' THEN 'その他'
	   WHEN f_yoyakukyotu.dankai = 'M' THEN '見積'
	   WHEN f_yoyakukyotu.dankai = 'H' THEN '弾込'
       ELSE '' 
  END  予約段階, 
  CASE WHEN f_yoyakukyotu.tantcd2 = 0  
       Then tanto1.nihong 
       ELSE tanto1.nihong || ' / ' || tanto2.nihong
  END AS 予約担当者, 
  f_yoyakusyosai.torflg AS 取消FLG 
FROM 
  f_yoyakukyotu
LEFT JOIN
  f_yoyakusyosai ON 
  f_yoyakukyotu.ynendo = f_yoyakusyosai.ynendo AND 
  f_yoyakukyotu.yrenbn = f_yoyakusyosai.yrenbn 
LEFT JOIN
  m_shisetu ON
  f_yoyakusyosai.sisecd = m_shisetu.sisecd 
LEFT JOIN
  m_heya ON
  f_yoyakusyosai.sisecd = m_heya.sisecd AND
  f_yoyakusyosai.heyacd = m_heya.heyacd
LEFT JOIN
  m_code as tanto1 ON
  f_yoyakukyotu.tantcd1 = to_number(tanto1.cd,'00000') AND
  tanto1.cdsyu = 'OPECD'
LEFT JOIN
  m_code as tanto2 ON
  f_yoyakukyotu.tantcd2= to_number(tanto2.cd, '00000')  AND
  tanto2.cdsyu = 'OPECD'
LEFT JOIN
  m_code as moku ON
  f_yoyakukyotu.mokucd = to_number(moku.cd, '00') AND
  moku.cdsyu = 'MOKUCD'
LEFT JOIN
  m_code as seisyu ON
  f_yoyakukyotu.seiinf = seisyu.cd AND
  seisyu.cdsyu = 'SEISYU'
WHERE 
  1 = 1 AND (f_yoyakukyotu.dankai = '7' or (f_yoyakukyotu.dankai <> '7' and f_yoyakusyosai.torflg = 2 ))
  @KOKCD
  @KOKNM
  @TELNM
  @RENNM
  @SAIJI
  @USEDAY
  @ENDDAY
  @KYSYMD
  @WARIFLG
  @WEBFLG
  @USENFLG
  @TEKIFLG
  @TANTO
  @SHISETU
  @HEYA
  @MOKUTEKI 
  @NAIYO 
  @USEN 
  @GENMEN 
  @CAN 
  @NET 
  @KKG 
  @TOKKIJK 
 ) as x2
where rk=1
) as x4 
WHERE NOT EXISTS ( SELECT * FROM
(select
x6.予約番号,
x6.枝番,
x6.使用日,
x6.曜日,
x6.連絡者名,
x6.催物名,
x6.開始日,
x6.終了日,
x6.顧客名,
x6.使用施設,
x6.使用部屋,
x6.請求状態,
x6.仮予約締日,
x6.予約段階,
x6.予約担当者,
x6.取消FLG
from
(select
rank() over(partition by trim(to_char(f_yoyakukyotu.ynendo, '00'))||trim(to_char(f_yoyakukyotu.yrenbn, '00000')) order by f_yoyakusyosai.yoyeda ) as rk,
  trim(to_char(f_yoyakukyotu.ynendo, '00'))||trim(to_char(f_yoyakukyotu.yrenbn, '00000')) AS 予約番号, 
  f_yoyakusyosai.yoyeda as 枝番, 
  overlay(overlay(Trim(to_char(f_yoyakusyosai.siyoub, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 使用日, 
  (ARRAY['日','月','火','水','木','金','土'])[EXTRACT(DOW FROM to_timestamp(to_char(f_yoyakusyosai.siyoub, '00000000'), 'YYYYMMDD'))+1] as 曜日, 
  f_yoyakukyotu.renkj AS 連絡者名, 
  CASE WHEN f_yoyakukyotu.daitel = @TELNUM THEN f_yoyakukyotu.daitel
	   WHEN f_yoyakukyotu.daifax = @TELNUM THEN f_yoyakukyotu.daifax 
	   WHEN f_yoyakukyotu.rentel = @TELNUM THEN f_yoyakukyotu.rentel 
	   WHEN f_yoyakukyotu.renfax = @TELNUM THEN f_yoyakukyotu.renfax 
	   WHEN f_yoyakukyotu.renkei = @TELNUM THEN f_yoyakukyotu.renkei
	   ELSE f_yoyakukyotu.rentel END 電話番号,
  f_yoyakukyotu.moyonm AS 催物名, 
  overlay(overlay(Trim(to_char(f_yoyakukyotu.staymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 開始日, 
  overlay(overlay(Trim(to_char(f_yoyakukyotu.endymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 終了日, 
  f_yoyakukyotu.kokkj AS 顧客名, 
  m_shisetu.sisenm AS 使用施設, 
  m_heya.heyanm AS 使用部屋, 
  seisyu.nihong AS 請求状態, 
  overlay(overlay(Trim(to_char(f_yoyakukyotu.kysymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 仮予約締日, 
  CASE WHEN f_yoyakukyotu.dankai = '1' THEN 
            CASE WHEN f_yoyakukyotu.kypymd = 0 Then
	             '引合い'
	        ELSE
	             '仮予約'
	        END
       WHEN f_yoyakukyotu.dankai = '2' THEN 
            CASE WHEN f_yoyakukyotu.jigyob = 0 Then
	             '事業計'
	        ELSE
                 CASE WHEN f_yoyakukyotu.jkcflg = 0 Then
	                  '計到待'
	             ELSE
                      CASE WHEN f_yoyakukyotu.jksflg = 0 Then
	                       '計決中'
	                  ELSE
	                       '計決済'
	                  END
	             END
	        END
       WHEN f_yoyakukyotu.dankai = '3' THEN 
                CASE WHEN f_yoyakukyotu.sinseb = 0 Then
	             '申請書'
                ELSE
                     CASE WHEN f_yoyakukyotu.ymcflg = 0 Then
                          '申到待'
                     ELSE
                          CASE WHEN f_yoyakukyotu.ymsflg = 0 Then
                               '申決中'
                          ELSE
                               '申決済'
                          END
                     END
               END
	   WHEN f_yoyakukyotu.dankai = '4' THEN '本予約'
	   WHEN f_yoyakukyotu.dankai = '5' THEN 'イベ済'
	   WHEN f_yoyakukyotu.dankai = '7' THEN '取消'
	   WHEN f_yoyakukyotu.dankai = '8' THEN 'キャ待'
	   WHEN f_yoyakukyotu.dankai = '9' THEN '点検'
	   WHEN f_yoyakukyotu.dankai = 'A' THEN 'その他'
	   WHEN f_yoyakukyotu.dankai = 'M' THEN '見積'
	   WHEN f_yoyakukyotu.dankai = 'H' THEN '弾込'
       ELSE '' 
  END  予約段階, 
  CASE WHEN f_yoyakukyotu.tantcd2 = 0  
       Then tanto1.nihong 
       ELSE tanto1.nihong || ' / ' || tanto2.nihong
  END AS 予約担当者, 
  f_yoyakusyosai.torflg AS 取消FLG 
FROM 
  f_yoyakukyotu
LEFT JOIN
  f_yoyakusyosai ON 
  f_yoyakukyotu.ynendo = f_yoyakusyosai.ynendo AND 
  f_yoyakukyotu.yrenbn = f_yoyakusyosai.yrenbn 
LEFT JOIN
  m_shisetu ON
  f_yoyakusyosai.sisecd = m_shisetu.sisecd 
LEFT JOIN
  m_heya ON
  f_yoyakusyosai.sisecd = m_heya.sisecd AND
  f_yoyakusyosai.heyacd = m_heya.heyacd
LEFT JOIN
  m_code as tanto1 ON
  f_yoyakukyotu.tantcd1 = to_number(tanto1.cd,'00000') AND
  tanto1.cdsyu = 'OPECD'
LEFT JOIN
  m_code as tanto2 ON
  f_yoyakukyotu.tantcd2= to_number(tanto2.cd, '00000')  AND
  tanto2.cdsyu = 'OPECD'
LEFT JOIN
  m_code as moku ON
  f_yoyakukyotu.mokucd = to_number(moku.cd, '00') AND
  moku.cdsyu = 'MOKUCD'
LEFT JOIN
  m_code as seisyu ON
  f_yoyakukyotu.seiinf = seisyu.cd AND
  seisyu.cdsyu = 'SEISYU'
WHERE 
  1 = 1 AND f_yoyakukyotu.dankai <> '7' and f_yoyakusyosai.torflg = 0 
  @KOKCD
  @KOKNM
  @TELNM
  @RENNM
  @SAIJI
  @USEDAY
  @ENDDAY
  @KYSYMD
  @WARIFLG
  @WEBFLG
  @USENFLG
  @TEKIFLG
  @TANTO
  @SHISETU
  @HEYA
  @MOKUTEKI 
  @NAIYO 
  @USEN 
  @GENMEN 
  @CAN 
  @NET 
  @KKG 
  @TOKKIJK 
 ) as x6
WHERE rk=1
) as x3
WHERE x3.予約番号 = x4.予約番号 ))
