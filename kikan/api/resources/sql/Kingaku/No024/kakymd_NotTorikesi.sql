-- 指定した確定日に、確定取消でない行があるか（現行 f_sonotashiyoryo_kakymd.sql ＋「確定日 = … And 確定処理フラグ <> 3」）
-- 2026-12-03 古屋さん依頼「お金：No.24 その他使用料」
SELECT count(*) AS cnt FROM f_sonotashiyoryo WHERE kakymd = :kakymd AND kakflg <> 3
