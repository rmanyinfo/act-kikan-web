-- 新しい登録通番（現行 f_sonotashiyoryo_max.sql：最大＋1、無ければ 0）
-- 2026-12-03 古屋さん依頼「お金：No.24 その他使用料」
SELECT COALESCE(max(entno) + 1, 0) AS maxno FROM f_sonotashiyoryo
