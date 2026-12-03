-- 選択行除外（現行 btnJyogai_Click：確定済でなければ処理前に戻す）
-- 2026-12-03 古屋さん依頼「お金：No.24 その他使用料」
UPDATE f_sonotashiyoryo SET kakflg = 0, kakymd = 0 WHERE kakflg <> 2 AND id = :id
