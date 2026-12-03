-- 最新収入確定済日（現行 RightUpDisp の中の文字の SQL）。2026-12-04 古屋さん依頼「お金：No.30 収入確定」
Select MAX(endymd) as endymd  From f_yoyakukyotu Where kakflg = 2 AND moyonm <> 'サポートサービス確定' AND dankai <> 'M' 
