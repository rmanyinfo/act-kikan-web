-- 現行 CA0001：ある日の予約状況（基幹 DB。読むだけ）
select sisecd, heyacd, yoyflg1, yoyflg2, yoyflg3, kisei1, kisei2, kisei3
  from f_yoyakujyokyo
 where taiymd = :taiymd
