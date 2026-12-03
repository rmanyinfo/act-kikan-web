-- チェック表を出した行を処理中にする（現行 check_UpdateStart.sql）
-- 2026-12-03 古屋さん依頼「お金：No.24 その他使用料」
UPDATE f_sonotashiyoryo SET kakflg = 1 WHERE kakflg = 0 AND id = :id
