-- 現行 RV0003・RV0004：その月の予約状況（基幹 DB。読むだけ）。taiymd > 年月00 and taiymd <= 年月31
select *
  from f_yoyakujyokyo
 where taiymd > :from_ymd
   and taiymd <= :to_ymd
