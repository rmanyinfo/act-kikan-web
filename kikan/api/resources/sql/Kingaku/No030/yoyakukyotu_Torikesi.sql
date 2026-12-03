-- 確定取消（現行 btnCancel_Click の中の文字の SQL）。2026-12-04 古屋さん依頼「お金：No.30 収入確定」
UPDATE f_yoyakukyotu SET kakflg = 3 WHERE kakflg = 2 AND ynendo = :ynendo AND yrenbn = :yrenbn
