-- No.137 MN0004 配信：確定配信は ustatus 0・mflg 1、キャンセル配信は ustatus 1・mflg 1（「他の連番も更新」は同じ申込番号の全部）
UPDATE web_mousikomi
   SET ustatus = :ustatus,
       mflg = '1'
 WHERE wentymd = :wentymd
   AND wenthms = :wenthms
   AND (CAST(:all_on AS int) = 1 OR wno = :wno)
