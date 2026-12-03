-- その他使用料の削除（現行 f_sonotashiyoryo_delete.sql）
-- 2026-12-03 古屋さん依頼「お金：No.24 その他使用料」
DELETE FROM f_sonotashiyoryo WHERE entno = :entno
