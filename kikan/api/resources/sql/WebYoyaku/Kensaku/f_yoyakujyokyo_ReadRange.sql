-- 現行 SE0002・FA0001：予約状況（基幹 DB。読むだけ）
-- 現行は (sisecd = 'xx' and heyacd = 'xxxx') or ... を文字でつないでいた。ここでは「施設CD-部屋CD」の一覧（カンマ区切り）をバインドで渡す。
select *
  from f_yoyakujyokyo
 where taiymd >= :from_ymd
   and taiymd <= :to_ymd
   and (sisecd || '-' || heyacd) = any (string_to_array(:cds, ','))
