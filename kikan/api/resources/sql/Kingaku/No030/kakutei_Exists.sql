-- f_yoyakukyotu_kakymd（その利用終了日に確定済があるか。現行は LoadDataTable で「endymd = 日 AND kakflg = 2」を付けて読む）。2026-12-04 古屋さん依頼「お金：No.30 収入確定」
SELECT * FROM (
SELECT ynendo, yrenbn, endymd, kakflg 
FROM f_yoyakukyotu 
) AS Q WHERE endymd = :endymd AND kakflg = 2
