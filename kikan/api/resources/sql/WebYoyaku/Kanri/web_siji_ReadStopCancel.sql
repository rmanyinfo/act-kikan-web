-- No.136 MN0003_stopcan：指示DB の受付番号（いちばん新しいもの）
SELECT *
  FROM web_siji
 WHERE wentymd = :wentymd
   AND wenthms = :wenthms
   AND wno = :wno
 ORDER BY entymd DESC, enthms DESC
