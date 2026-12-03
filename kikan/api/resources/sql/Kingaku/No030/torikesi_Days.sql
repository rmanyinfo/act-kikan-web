-- 確定取消中の利用終了日（現行 RightUpDisp の中の文字の SQL）。2026-12-04 古屋さん依頼「お金：No.30 収入確定」
Select endymd From f_yoyakukyotu Where kakflg = 3 Group by endymd order by endymd DESC  
