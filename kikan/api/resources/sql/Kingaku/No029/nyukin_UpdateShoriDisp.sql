-- f_nyukin_UpdateShoriDisp（読み込むたびに、処理中の入金と同じ請求の入金を処理中にする）。2026-12-04 古屋さん依頼「お金：No.29 入金確定」
UPDATE f_nyukin SET 
  kakflg = 1,
  kakymd = :kakymd,
  rewymd = cast(trim(to_char(now(), 'yyyymmdd')) as integer) 
WHERE (snendo, srenbn, seieda) IN
  (SELECT sub.snendo, sub.srenbn, sub.seieda from f_nyukin AS sub WHERE sub.kakflg = 1) AND kakflg <> 2
