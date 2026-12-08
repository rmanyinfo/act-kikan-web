-- 現行 ST0003：キャンセル受付（ustatus 0 → 2）・キャンセル停止受付（2 → 3）。今のステータスが from のときだけ変える
UPDATE web_mousikomi
   SET ustatus = :to
 WHERE ustatus = :from
   AND wentymd = :wentymd
   AND wenthms = :wenthms
   AND wno = :wno
   AND kokcd = :kokcd
