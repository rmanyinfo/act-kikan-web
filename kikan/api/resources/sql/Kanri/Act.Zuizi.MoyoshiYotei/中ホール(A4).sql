-- 現行テンプレート 中ホール(A4).xlsx の設定シート **CommandText を写した（起動時・テンプレートを選び直したときの列。現行 FormKanri は WHERE 0 = 1 で読むので 0 件）。2026-12-04 古屋さん依頼「集計：No.61 催物予定表（技術用）」
SELECT distinct
 B.SIYOUB as 使用日, 
'（' || SUBSTRING(A.KOKKJ,1,19) || '）' AS 主催者名,
 SUBSTRING(A.MOYONM,1,21) AS 催事名,
 '' as 使用時間帯,
(Trim(to_char(A.ynendo, '00')) || Trim(to_char(A.yrenbn, '00000'))) AS 予約番号 ,
 '' as 規模,
 '' as リハ1,
 '' as リハ2 
FROM f_yoyakukyotu A INNER JOIN f_yoyakusyosai B ON (A.YRENBN = B.YRENBN) AND (A.YNENDO = B.YNENDO)
WHERE 
(A.DANKAI='1' Or A.DANKAI='2' Or A.DANKAI='3' Or 
A.DANKAI='4' Or A.DANKAI='5' Or A.DANKAI='9') AND 
B.SISECD='01' AND 
B.TORFLG=0 AND 
B.SIYOUB>=20111001 AND 
B.SIYOUB<=20111031
ORDER BY 使用日
