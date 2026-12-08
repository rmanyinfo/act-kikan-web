-- No.136 MN0003_stopcan キャン中停止：ステータスを受付手続中（0）に戻す
UPDATE web_mousikomi
   SET ustatus = 0
 WHERE wentymd = :wentymd
   AND wenthms = :wenthms
   AND wno = :wno
