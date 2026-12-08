-- No.135 MN0002_select 処理選択・No.136 MN0003_stopcan キャン中停止：申込 1 件と利用者（web_kokyaku）
--   現行のまま SELECT *（同じ名前の列 kokcd・kokkj・kokkn・daitel は後ろの web_kokyaku の値になる）
SELECT *
  FROM web_mousikomi AS mo
  LEFT JOIN web_kokyaku AS cl ON cl.kokcd = mo.kokcd
 WHERE wentymd = :wentymd
   AND wenthms = :wenthms
   AND wno = :wno
 ORDER BY wno DESC
