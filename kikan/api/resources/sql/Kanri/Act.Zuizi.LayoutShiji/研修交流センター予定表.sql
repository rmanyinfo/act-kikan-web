-- 現行テンプレート「研修交流センター予定表」の設定シートの CommandText（起動時・テンプレートを選び直したときの列。WHERE 0 = 1 で読む）。2026-12-04 古屋さん依頼「集計：No.59 レイアウト指示書」
SELECT distinct 
'' as 部屋,
'' as 使用日, 
'' as ソート, 
'' AS 主催者名A, 
'' as 段階A,
'' as 催物A,
'' AS 主催者名P, 
'' as 段階P,
'' as 催物P,
'' AS 主催者名N, 
'' as 段階N,
'' as 催物N 
FROM  f_yoyakukyotu
