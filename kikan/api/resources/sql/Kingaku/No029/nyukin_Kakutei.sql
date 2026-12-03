-- 入金確定（現行 btnKakutei_Click の中の文字の SQL）。2026-12-04 古屋さん依頼「お金：No.29 入金確定」
UPDATE f_nyukin SET  kakflg = 2, kakymd = :kakymd, rewymd = :rewymd WHERE nnendo = :nnendo AND nrenbn = :nrenbn
