-- 確定取消：予約共通は消さずに取消の形にする（現行 2013/03/21 の変更）
-- 2026-12-03 古屋さん依頼「お金：No.24 その他使用料」
UPDATE f_yoyakukyotu SET dankai = '7', nyukin = 0, bihinr = 0, zatur = 0, cyusyar = 0, gokeir = 0, seisum = 0, torflg = 2, rewymd = :rewymd
 WHERE ynendo = :ynendo AND yrenbn = :yrenbn
