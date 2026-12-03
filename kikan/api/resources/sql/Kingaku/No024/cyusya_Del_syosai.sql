-- 駐車場の削除（現行 cyusya_del1〜4.sql）：f_yoyakusyosai
-- 2026-12-03 古屋さん依頼「お金：No.24 その他使用料」
DELETE FROM f_yoyakusyosai WHERE ynendo = :ynendo AND yrenbn = :yrenbn
