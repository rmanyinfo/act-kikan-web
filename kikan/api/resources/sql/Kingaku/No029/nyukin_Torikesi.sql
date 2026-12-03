-- 確定取消（現行 btnCancel_Click の中の文字の SQL）。2026-12-04 古屋さん依頼「お金：No.29 入金確定」
UPDATE f_nyukin SET  kakflg = 3, rewymd = cast(Trim(to_char(Now(), 'yyyymmdd')) as integer) WHERE kakflg = 2 AND nnendo = :nnendo AND nrenbn = :nrenbn
