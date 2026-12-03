-- 見積詳細の一覧（No.16 見積のみ登録：現行 FormMitumoriSakusei の f_yoyakusyosai_Read。No.8 の一覧と違うのは「打合」の印で、
-- 備考ではなく打合備考（uchibiko）を見る。列の名前は No.8 にそろえた。予約番号は ynendo・yrenbn で絞る。並びは処理枝番）
-- 2026-12-03 古屋さん依頼「見積：No.8「見積作成」・No.16 見積のみ登録（予約の残り）」
SELECT
--  overlay(overlay(Trim(to_char(f_yoyakusyosai.staymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 開始日, 
  f_yoyakusyosai.yoyeda AS 処理枝番,
  f_yoyakusyosai.sisecd AS 施設コード,
  m_shisetu.sisenm AS 使用施設,
  f_yoyakusyosai.heyacd AS 部屋コード,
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
  f_yoyakusyosai.siyoub AS 処理日付, 
  (ARRAY['日','月','火','水','木','金','土'])[EXTRACT(DOW FROM to_timestamp(to_char(f_yoyakusyosai.siyoub, '00000000'), 'YYYYMMDD'))+1] as 曜日, 
  f_yoyakusyosai.siyouh1 AS 時間帯1,
  f_yoyakusyosai.siyouh2 AS 時間帯2,
  f_yoyakusyosai.statim AS 開始時刻,
  f_yoyakusyosai.endtim AS 終了時刻,
  f_yoyakusyosai.torflg AS 取消,
  f_yoyakusyosai.biko AS 備考,
  CASE WHEN f_yoyakusyosai.saidisp = 0 AND f_yoyakusyosai.saihsk = '' AND 
            f_yoyakusyosai.timedisp = 0  AND f_yoyakusyosai.timehsk = '' AND 
	    f_yoyakusyosai.rayout = 0 AND 
	    f_yoyakusyosai.yotenin1 = 0  AND f_yoyakusyosai.yotenin2 = 0 AND 
	    f_yoyakusyosai.bihinsiyo = 0 AND 
	    f_yoyakusyosai.eizosiji = 0   AND f_yoyakusyosai.eizohsk = '' AND 
	    f_yoyakusyosai.cablesiji = 0   AND f_yoyakusyosai.cablehsk = '' AND 
	    f_yoyakusyosai.mochisiji = 0   AND f_yoyakusyosai.mochihsk = '' AND 
	    f_yoyakusyosai.pcflg = 0  AND f_yoyakusyosai.pjflg = 0  AND 
	    f_yoyakusyosai.eatsiji = 0   AND f_yoyakusyosai.eathsk = '' AND 	
            f_yoyakusyosai.gyonm = '' AND 	
	    f_yoyakusyosai.buppsiji = 0   AND f_yoyakusyosai.bupphsk = '' AND 	
	    f_yoyakusyosai.nimosiji = 0   AND f_yoyakusyosai.nimohsk = '' AND 
	    f_yoyakusyosai.uchibiko = ''    THEN
		''
	ELSE
		'*'
	END AS 打合,
	CASE WHEN f_yoyakusyosai.syoflg = 1 Then
	'*'
	ELSE
	''
	END AS 諸室,
	CASE WHEN f_yoyakusyosai.bihflg = 1 Then
	'*'
	ELSE
	''
	END AS 備品,
	CASE WHEN f_yoyakusyosai.zatur <> 0 Then
	'*'
	ELSE
	''
	END AS 雑収,
	trim(to_char(f_yoyakusyosai.gokeir, '999,999,999'))  AS 使用料,
	CASE WHEN f_yoyakusyosai.memoflg1 = 0 And f_yoyakusyosai.memoflg2 = 0 And f_yoyakusyosai.memoflg3 = 0 Then
	''
	ELSE
	     CASE WHEN f_yoyakusyosai.memoflg1 = 1 And f_yoyakusyosai.memoflg2 = 0 And f_yoyakusyosai.memoflg3 = 0 Then
		'A'
		 ELSE
	          CASE WHEN f_yoyakusyosai.memoflg1 = 0 And f_yoyakusyosai.memoflg2 = 1 And f_yoyakusyosai.memoflg3 = 0 Then
			  'P'
	          ELSE
	               CASE WHEN f_yoyakusyosai.memoflg1 = 1 And f_yoyakusyosai.memoflg2 = 1 And f_yoyakusyosai.memoflg3 = 0  Then
			       'AP'
	               ELSE
	                    CASE WHEN f_yoyakusyosai.memoflg1 = 0 And f_yoyakusyosai.memoflg2 = 0 And f_yoyakusyosai.memoflg3 = 1  Then
			            'N'
	                    ELSE
	                         CASE WHEN f_yoyakusyosai.memoflg1 = 1 And f_yoyakusyosai.memoflg2 = 0 And f_yoyakusyosai.memoflg3 = 1  Then
			                'AN'
	                         ELSE
	                              CASE WHEN f_yoyakusyosai.memoflg1 = 0 And f_yoyakusyosai.memoflg2 = 1 And f_yoyakusyosai.memoflg3 = 1  Then
				                  'PN'
	                              ELSE
				                  'Z'
			                      END
			                 END
			            END
			       END
			  END
		 END
    END as メモ,

	CASE WHEN f_yoyakusyosai.canflg1 = 0 And f_yoyakusyosai.canflg2 = 0 And f_yoyakusyosai.canflg3 = 0 Then
	''
	ELSE
	     CASE WHEN f_yoyakusyosai.canflg1 = 1 And f_yoyakusyosai.canflg2 = 0 And f_yoyakusyosai.canflg3 = 0 Then
		'A'
		 ELSE
	          CASE WHEN f_yoyakusyosai.canflg1 = 0 And f_yoyakusyosai.canflg2 = 1 And f_yoyakusyosai.canflg3 = 0 Then
			  'P'
	          ELSE
	               CASE WHEN f_yoyakusyosai.canflg1 = 1 And f_yoyakusyosai.canflg2 = 1 And f_yoyakusyosai.canflg3 = 0  Then
			       'AP'
	               ELSE
	                    CASE WHEN f_yoyakusyosai.canflg1 = 0 And f_yoyakusyosai.canflg2 = 0 And f_yoyakusyosai.canflg3 = 1  Then
			            'N'
	                    ELSE
	                         CASE WHEN f_yoyakusyosai.canflg1 = 1 And f_yoyakusyosai.canflg2 = 0 And f_yoyakusyosai.canflg3 = 1  Then
			                'AN'
	                         ELSE
	                              CASE WHEN f_yoyakusyosai.canflg1 = 0 And f_yoyakusyosai.canflg2 = 1 And f_yoyakusyosai.canflg3 = 1  Then
				                  'PN'
	                              ELSE
				                  'Z'
			                      END
			                 END
			            END
			       END
			  END
		 END
    END as キャン中,
  trim(to_char(f_yoyakusyosai.siyoub, '0000/00/00'))  AS 使用日, 
  CASE WHEN f_yoyakusyosai.torflg = 0  Then
       ''
  ELSE
       '取消'
  END AS 表示取消,
  trim(to_char(f_yoyakusyosai.yoyeda, '000'))  AS 枝番
FROM
  f_yoyakusyosai
LEFT JOIN
  m_shisetu ON
  f_yoyakusyosai.sisecd = m_shisetu.sisecd
LEFT JOIN
  m_heya ON
  f_yoyakusyosai.sisecd = m_heya.sisecd AND
  f_yoyakusyosai.heyacd = m_heya.heyacd
  WHERE f_yoyakusyosai.ynendo = :ynendo AND f_yoyakusyosai.yrenbn = :yrenbn
ORDER BY f_yoyakusyosai.yoyeda

