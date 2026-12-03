-- 現行リソース f_bihinyoyakujyokyo_select.sql を写した。2 か所の where は「e.siyoub（使用日）が期間の中」をバインドにし（2 か所目は s_2・e_2）、施設を選んだときだけ施設の条件を足す（コントローラで置きかえ）。単価の 2 か所（TKB1・TKB2）は「単価別」のチェックで決まった 2 とおりの文字。2026-12-04 古屋さん依頼「集計：No.57 備品別使用実績一覧表」
SELECT 
b.nihong as 備品名,
c.KIKANM as 規格名称,
d.SISENM as 使用場所,
sum(a.gokei) as 予約数,
sum(a.jitusu) as 課金数,
@TKB1 as 使用料単価,
(case when z.カウント = 1 then ''
     else '*' end ) as 複数単価,
sum(a.bihryo) as 使用料合計
FROM public.f_bihinyoyaku as a 
LEFT JOIN m_code as b on a.daibun || a.chubun || a.syobun = b.cd
LEFT JOIN m_bihinkyotu as c on a.daibun = c.daibun and a.chubun = c.chubun and a.syobun = c.syobun and a.hheycd = c.hheycd and a.hsiscd = c.hsiscd and a.kikacd = c.kikacd
LEFT JOIN m_shisetu d ON A.HSISCD = d.SISECD
LEFT JOIN f_yoyakusyosai as e on a.ynendo = e.ynendo and a.yrenbn = e.yrenbn and a.yoyeda = e.yoyeda 
LEFT JOIN (
select 
x.備品名,
x.規格名称,
x.使用場所,
x.備品CD,
count(x.使用料単価) as カウント
From (
SELECT 
b.nihong as 備品名,
c.KIKANM as 規格名称,
d.SISENM as 使用場所,
a.tanka as 使用料単価,
a.daibun  || a.chubun || a.syobun as 備品CD
FROM public.f_bihinyoyaku as a 
LEFT JOIN m_code as b on a.daibun || a.chubun || a.syobun = b.cd
LEFT JOIN m_bihinkyotu as c on a.daibun = c.daibun and a.chubun = c.chubun and a.syobun = c.syobun and a.hheycd = c.hheycd and a.hsiscd = c.hsiscd and a.kikacd = c.kikacd
LEFT JOIN m_shisetu d ON A.HSISCD = d.SISECD
LEFT JOIN f_yoyakusyosai as e on a.ynendo = e.ynendo and a.yrenbn = e.yrenbn and a.yoyeda = e.yoyeda 
WHERE e.siyoub >= :s AND e.siyoub <= :e @sisetu
GROUP BY b.nihong,c.KIKANM,d.SISENM,a.tanka,a.daibun,a.chubun,a.syobun
ORDER BY a.daibun ASC, a.chubun ASC, a.syobun ASC,c.KIKANM asc,d.SISENM asc ) as X

GROUP BY x.備品名,x.規格名称,x.使用場所,x.備品CD
) as z on b.nihong = z.備品名 and c.KIKANM = z.規格名称 and d.SISENM = z.使用場所 and a.daibun  || a.chubun || a.syobun = z.備品CD
WHERE e.siyoub >= :s_2 AND e.siyoub <= :e_2 @sisetu_2
GROUP BY b.nihong,c.KIKANM,d.SISENM @TKB2 ,a.daibun,a.chubun,a.syobun,z.カウント

