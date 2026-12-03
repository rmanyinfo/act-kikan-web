-- 現行 Act.Yoyaku.YoyakuSyokai の Resources/f_yoyaku_Read.sql のコピー（2026-12-03 古屋さん依頼「予約の残り No.12 予約照会」）
-- @名前 は No012YoyakuSyokaiRepository でバインド付きの条件に置き換える（現行は文字列で埋めていた）
SELECT 
  trim(to_char(f_yoyakukyotu.ynendo, '00'))||trim(to_char(f_yoyakukyotu.yrenbn, '00000')) AS 予約番号, 
  f_yoyakusyosai.yoyeda AS 枝番, 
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
  CASE
        WHEN f_yoyakusyosai.siyoub >= m_heya.hntekib2 THEN
            CASE
                WHEN f_yoyakusyosai.siyoub >= m_heya.hntekib3 THEN
                    CASE
                        WHEN f_yoyakusyosai.siyoub >= m_heya.hntekib4
                            THEN m_heya.heyanm4
                        ELSE
                            m_heya.heyanm3
                    END
                ELSE
                    m_heya.heyanm2
            END
        ELSE
            m_heya.heyanm
   END AS 使用部屋, 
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
  1 = 1
  @KOKCD
  @KOKNM
  @TELNM
  @RENNM
  @SAIJI
  @CHKS
  @USEDAY
  @ENDDAY
  @KYSYMD
  @WARIFLG
  @WEBFLG
  @USENFLG
  @TEKIFLG
  @TORI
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
GROUP BY
  trim(to_char(f_yoyakukyotu.ynendo, '00'))||trim(to_char(f_yoyakukyotu.yrenbn, '00000')),
  f_yoyakusyosai.yoyeda, 
  f_yoyakusyosai.siyoub, 
  f_yoyakukyotu.renkj,
  f_yoyakukyotu.daitel,
  f_yoyakukyotu.daifax,
  f_yoyakukyotu.rentel,
  f_yoyakukyotu.renfax,
  f_yoyakukyotu.renkei,
  f_yoyakukyotu.moyonm,
  f_yoyakukyotu.staymd,
  f_yoyakukyotu.endymd,
  f_yoyakukyotu.kokkj,
  m_shisetu.sisenm,
  m_heya.heyanm,
  tanto1.nihong,
  tanto2.nihong,
  seisyu.nihong,
  f_yoyakukyotu.tantcd2,
  f_yoyakukyotu.dankai,
  f_yoyakukyotu.kysymd,
  f_yoyakusyosai.torflg, 
  f_yoyakukyotu.kypymd, 
  f_yoyakukyotu.jigyob, 
  f_yoyakukyotu.jkcflg, 
  f_yoyakukyotu.jksflg, 
  f_yoyakukyotu.sinseb, 
  f_yoyakukyotu.ymcflg, 
  f_yoyakukyotu.ymsflg,
  m_heya.heyanm,
m_heya.heyanm2,
m_heya.heyanm3,
m_heya.heyanm4,
m_heya.hntekib2,
m_heya.hntekib3,
m_heya.hntekib4
