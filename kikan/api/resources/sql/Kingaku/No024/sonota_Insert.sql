-- その他使用料の追加（現行 f_sonotashiyoryo_insert.sql。文字を埋め込んでいたのをバインドに）
-- 2026-12-03 古屋さん依頼「お金：No.24 その他使用料」
INSERT INTO f_sonotashiyoryo (entno, snendo, srenbn, seieda, siyoub, basyo, kokcd, kokkj, bihsyb, suryo, tani, tanka, siryo, rewymd, entymd, ryosyu, kakflg, kakymd, zei, syozei)
VALUES (:entno, :snendo, :srenbn, :seieda, :siyoub, :basyo, :kokcd, :kokkj, :bihsyb, :suryo, :tani, :tanka, :siryo, :rewymd, :entymd, :ryosyu, :kakflg, :kakymd, :zei, :syozei)
