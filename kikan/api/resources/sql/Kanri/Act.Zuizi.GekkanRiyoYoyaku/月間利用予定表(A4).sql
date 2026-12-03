-- 現行テンプレート「月間利用予定表(A4).xlsx」の設定シート **CommandText をそのまま写した（起動時・テンプレートを選び直したときの列だけに使う。現行も表示は get_data.sql）。2026-12-04 古屋さん依頼「一覧：No.60 月間利用予定表」
SELECT distinct
 B.SIYOUB as 使用日,
 case when b.youbcd = 1 then '（日）'
      when b.youbcd = 2 then '（月）'
      when b.youbcd = 3 then '（火）'
      when b.youbcd = 4 then '（水）'
      when b.youbcd = 5 then '（木）'
      when b.youbcd = 6 then '（金）'
      when b.youbcd = 7 then '（土）' end as 曜日,
 '' as 使用時間帯,
 b.sisecd as 施設コード,
 case when b.sisecd = '02' then '大ホール'
      when b.sisecd = '01' then '中ホール'
      when b.sisecd = '11' then '展示'
      when b.sisecd = '03' then 'コングレス'
      when b.sisecd = '21' then '研修' end as 施設,
 '' as 部屋コード,'' as 使用部屋,
 SUBSTRING(A.MOYONM,1,21) AS 催事名,
 '（' || SUBSTRING(A.KOKKJ,1,19) || '）' AS 主催者名,
 '' AS 予約段階, A.ynendo AS 年度, A.yrenbn AS 連番
FROM f_yoyakukyotu A INNER JOIN f_yoyakusyosai B ON (A.YRENBN = B.YRENBN) AND (A.YNENDO = B.YNENDO)
WHERE (A.DANKAI='1' Or A.DANKAI='2' Or A.DANKAI='3' Or A.DANKAI='4' Or A.DANKAI='5' Or A.DANKAI='9') 
AND (
(B.SISECD='02') OR 
(B.SISECD='01') OR 
(B.SISECD='11') OR
(B.SISECD='03' AND B.HEYACD IN ('3001','8301','4001','8401')) OR 
(B.SISECD='21' AND B.HEYACD IN ('2001','8201','6002','8602'))
) AND B.TORFLG=0 
AND B.SIYOUB>=20111001 AND B.SIYOUB<=20111031
ORDER BY 使用日,施設コード
