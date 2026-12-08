-- 直前割引の部屋（施設 21・部屋 3001〜3005）の空いている部屋の数を日ごとに数える（No.91・92）
-- 現行は午前（yoyano1 = 0）・午後（yoyano2）・夜（yoyano3）で 3 本の SELECT。Web版は 1 本で 3 つを数える（数は同じ）
-- 2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」（現行 ResInfCnvProc・ResInfCnvBAProc の FrmMain.vb）
SELECT taiymd,
       COUNT(*) FILTER (WHERE yoyano1 = 0) AS acnt,
       COUNT(*) FILTER (WHERE yoyano2 = 0) AS pcnt,
       COUNT(*) FILTER (WHERE yoyano3 = 0) AS ncnt
  FROM f_yoyakujyokyo
 WHERE taiymd >= :from AND taiymd <= :to
   AND sisecd = '21' AND heyacd >= '3001' AND heyacd <= '3005'
 GROUP BY taiymd
 ORDER BY taiymd
