-- f_nyukin_UpdateStart（入金チェック表を出したあと、表示中の入金を処理中にする）。2026-12-04 古屋さん依頼「お金：No.29 入金確定」
UPDATE f_nyukin SET 
  kakflg = 1,
  kakymd = :kakymd,
  rewymd = :rewymd 
WHERE kakflg <> 2 AND f_nyukin.nnendo = :nnendo AND f_nyukin.nrenbn = :nrenbn
