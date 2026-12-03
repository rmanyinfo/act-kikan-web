-- 領収書の発行（現行 f_sonotashiyoryo_update_ryosyu.sql）
-- 2026-12-03 古屋さん依頼「お金：No.24 その他使用料」
UPDATE f_sonotashiyoryo SET ryosyu = 1, ryono = :ryono, ryoeda = :ryoeda WHERE entno = :entno
