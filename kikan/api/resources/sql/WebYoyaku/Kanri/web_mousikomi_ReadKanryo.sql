-- No.137 MN0004 配信完了：配信した申込（「他の連番も更新」のときは同じ申込番号の全部）と利用者
SELECT *
  FROM web_mousikomi AS mo
  LEFT JOIN web_kokyaku AS cl ON cl.kokcd = mo.kokcd
 WHERE wentymd = :wentymd
   AND wenthms = :wenthms
   AND (CAST(:all_on AS int) = 1 OR wno = :wno)
 ORDER BY wentymd, wenthms, wno
