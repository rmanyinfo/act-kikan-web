-- 現行リソース cmbSiyoub_select.sql（対象年月のコンボ）をそのまま写した。2026-12-04 古屋さん依頼「一覧：No.60 月間利用予定表」
SELECT distinct
 B.SIYOUB/100 as 年月
FROM f_yoyakukyotu A INNER JOIN f_yoyakusyosai B ON (A.YRENBN = B.YRENBN) AND (A.YNENDO = B.YNENDO)
WHERE (A.DANKAI='1' Or A.DANKAI='2' Or A.DANKAI='3' Or A.DANKAI='4' Or A.DANKAI='5' Or A.DANKAI='9' Or A.DANKAI='H') 
AND (
(B.SISECD='02') OR 
(B.SISECD='01') OR 
(B.SISECD='03' AND B.HEYACD IN ('3001','8301','4001','8401')) OR 
(B.SISECD='21' AND B.HEYACD IN ('2001','8201','6002','8602'))
) AND B.TORFLG=0 
ORDER BY 年月;

