-- 現行リソース get_ten.sql を写した。対象年月の置きかえの印はバインド（:ym1・:ym2 …）にする。2026-12-04 古屋さん依頼「集計：No.61 催物予定表（技術用）」
SELECT 
 B.SIYOUB as 使用日, 
 '1' AS 展示,
 coalesce(SUBSTRING(A.kokrya ,1,19),'') AS 主催者名, 
 coalesce(SUBSTRING(A.moyorya,1,21),'') AS 催事名, 
 coalesce(coalesce(b.siyouh1, '') || coalesce(b.siyouh2, ''),'') AS 使用時間帯, 
 Trim(to_char(A.ynendo, '00')) || Trim(to_char(A.yrenbn, '00000')) AS 予約番号
FROM f_yoyakukyotu A
     LEFT JOIN f_yoyakusyosai B ON (A.YRENBN = B.YRENBN) AND (A.YNENDO = B.YNENDO) 
WHERE (A.DANKAI='1' Or A.DANKAI='2' Or A.DANKAI='3' Or A.DANKAI='4' Or A.DANKAI='5' Or A.DANKAI='9') 
AND (B.SISECD='11' AND B.HEYACD IN ('1001','1002','1005')) AND B.TORFLG=0 
AND B.SIYOUB/100=@siyoub

UNION ALL
SELECT 
 B.SIYOUB as 使用日, 
 '2' AS 展示,
 coalesce(SUBSTRING(A.kokrya ,1,19),'') AS 主催者名, 
 coalesce(SUBSTRING(A.moyorya,1,21),'') AS 催事名, 
 coalesce(coalesce(b.siyouh1, '') || coalesce(b.siyouh2, ''),'') AS 使用時間帯, 
 Trim(to_char(A.ynendo, '00')) || Trim(to_char(A.yrenbn, '00000')) AS 予約番号
FROM f_yoyakukyotu A
     LEFT JOIN f_yoyakusyosai B ON (A.YRENBN = B.YRENBN) AND (A.YNENDO = B.YNENDO) 
WHERE (A.DANKAI='1' Or A.DANKAI='2' Or A.DANKAI='3' Or A.DANKAI='4' Or A.DANKAI='5' Or A.DANKAI='9') 
AND (B.SISECD='11' AND B.HEYACD IN ('1001','1003','1005','1006')) AND B.TORFLG=0 
AND B.SIYOUB/100=@siyoub

UNION ALL
SELECT 
 B.SIYOUB as 使用日, 
 '3' AS 展示,
 coalesce(SUBSTRING(A.kokrya ,1,19),'') AS 主催者名, 
 coalesce(SUBSTRING(A.moyorya,1,21),'') AS 催事名, 
 coalesce(coalesce(b.siyouh1, '') || coalesce(b.siyouh2, ''),'') AS 使用時間帯, 
 Trim(to_char(A.ynendo, '00')) || Trim(to_char(A.yrenbn, '00000')) AS 予約番号
FROM f_yoyakukyotu A 
     LEFT JOIN f_yoyakusyosai B ON (A.YRENBN = B.YRENBN) AND (A.YNENDO = B.YNENDO) 
WHERE (A.DANKAI='1' Or A.DANKAI='2' Or A.DANKAI='3' Or A.DANKAI='4' Or A.DANKAI='5' Or A.DANKAI='9') 
AND (B.SISECD='11' AND B.HEYACD IN ('1001','1004','1006')) AND B.TORFLG=0 
AND B.SIYOUB/100=@siyoub

ORDER BY 使用日,展示;
