-- 消費税（現行 f_sonotashiyoryo_update_syozei.sql：登録通番のいちばん若い通番の行だけに書く）
-- 2026-12-03 古屋さん依頼「お金：No.24 その他使用料」
UPDATE f_sonotashiyoryo SET syozei = :syozei
 WHERE entno = :entno AND id = (SELECT min(id) FROM f_sonotashiyoryo WHERE entno = :entno2 GROUP BY entno)
