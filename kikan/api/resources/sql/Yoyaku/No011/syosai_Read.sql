-- 予約詳細の1件（現行 f_yoyakusyosaiDAO.ReadYoyakuSyosai）
-- 2026-12-03 古屋さん依頼「施設予約（No.8）区切り2（予約詳細 No.11 の表示）」
SELECT * FROM f_yoyakusyosai WHERE ynendo = :ynendo AND yrenbn = :yrenbn AND yoyeda = :yoyeda
