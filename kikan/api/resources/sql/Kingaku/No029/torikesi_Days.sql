-- 確定取消中の日（現行 RightUpDisp の中の文字の SQL）。2026-12-04 古屋さん依頼「お金：No.29 入金確定」
Select kakymd From f_nyukin Where kakflg = 3 Group by kakymd order by kakymd DESC  
