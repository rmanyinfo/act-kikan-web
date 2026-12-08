-- No.136 MN0003：指示DB の受付番号（entymd-enthms）。現行は ORDER BY なしの 1 行目
SELECT entymd, enthms
  FROM web_siji
 WHERE wentymd = :wentymd
   AND wenthms = :wenthms
   AND wno = :wno
