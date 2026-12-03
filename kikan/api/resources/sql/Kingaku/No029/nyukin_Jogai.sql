-- 選択除外（現行 btnJyogai_Click の中の文字の SQL）。2026-12-04 古屋さん依頼「お金：No.29 入金確定」
UPDATE f_nyukin SET kakflg = 0, kakymd = 0 WHERE kakflg <> 2 AND nnendo = :nnendo AND nrenbn = :nrenbn
