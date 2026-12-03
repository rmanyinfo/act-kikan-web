-- 現行リソース cmbSiyoub_select.sql を写した。2026-12-04 古屋さん依頼「集計：No.61 催物予定表（技術用）」
SELECT distinct
 B.SIYOUB/100 as 年月
FROM f_yoyakukyotu A INNER JOIN f_yoyakusyosai B ON (A.YRENBN = B.YRENBN) AND (A.YNENDO = B.YNENDO)
WHERE (A.DANKAI='1' Or A.DANKAI='2' Or A.DANKAI='3' Or A.DANKAI='4' Or A.DANKAI='5' Or A.DANKAI='9') 
AND (
(B.SISECD='01') OR 
(B.SISECD='02') OR 
(B.SISECD='11' AND B.HEYACD IN ('1001','1002','1003','1004','1005','1006')) OR 
(B.SISECD='05') OR 
(B.SISECD='06') OR 
(B.SISECD='14')
) AND B.TORFLG=0 
ORDER BY 年月;

