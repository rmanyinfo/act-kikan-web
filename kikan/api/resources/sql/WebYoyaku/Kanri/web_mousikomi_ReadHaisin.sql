-- No.136 MN0003 確定配信・キャンセル配信：同じ申込番号の全部の連番と利用者（メールの文は全部の連番から作る）
SELECT *
  FROM web_mousikomi AS mo
  LEFT JOIN web_kokyaku AS cl ON cl.kokcd = mo.kokcd
 WHERE wentymd = :wentymd
   AND wenthms = :wenthms
 ORDER BY wno DESC
