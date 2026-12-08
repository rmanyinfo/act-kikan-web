-- 現行 ST0001・ST0002：利用者の Web申込（新しい開催日から）
SELECT *
  FROM web_mousikomi
 WHERE kokcd = :kokcd
 ORDER BY staymd DESC
