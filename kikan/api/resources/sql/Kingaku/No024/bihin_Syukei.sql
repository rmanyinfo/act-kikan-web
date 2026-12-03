-- 備品予約の集計（現行 f_sonotashiyoryo_BihinSyukei.sql：処理中・確定取消の行を使用日・備品種別・単価ごとに）
-- 2026-12-03 古屋さん依頼「お金：No.24 その他使用料」
SELECT siyoub, bihsyb, sum(suryo) AS suryo, tanka, sum(siryo) AS gokei
  FROM f_sonotashiyoryo
 WHERE kakflg = 1 or kakflg = 3
 GROUP BY siyoub, bihsyb, tanka
 ORDER BY bihsyb
