-- その他使用料の更新（現行 f_sonotashiyoryo_update.sql。文字を埋め込んでいたのをバインドに）
-- 2026-12-03 古屋さん依頼「お金：No.24 その他使用料」
UPDATE f_sonotashiyoryo SET kokcd = :kokcd, kokkj = :kokkj, suryo = :suryo, siryo = :siryo, kakymd = :kakymd, rewymd = :rewymd, zei = :zei, syozei = :syozei
 WHERE id = :id
