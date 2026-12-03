-- 最新入金確定済日（現行 RightUpDisp の中の文字の SQL。[2017.11.29][No875] seikbn <> 1 を足したもの）。2026-12-04 古屋さん依頼「お金：No.29 入金確定」
Select MAX(kakymd) as kakymd  From f_nyukin Where kakflg = 2 AND seikbn <> 1 
