-- 確定取消：予約詳細は消さずに取消の形にする（現行 2013/03/21 の変更）
-- 2026-12-03 古屋さん依頼「お金：No.24 その他使用料」
UPDATE f_yoyakusyosai SET skijyr = 0, bihinr = 0, zatur = 0, cyusyar = 0, gokeir = 0, kihonr = 0, seisum = 0, torflg = 2, bihflg = 2, syoflg = 2, rewymd = :rewymd
 WHERE ynendo = :ynendo AND yrenbn = :yrenbn
