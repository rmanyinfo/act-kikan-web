-- 予約詳細（現行：SELECT * … ORDER BY ynendo, yrenbn, siyoub, sisecd, heyacd, yoyeda）
-- 2026-12-03 古屋さん依頼「見積：No.8「見積作成」・No.16 見積のみ登録（予約の残り）」：見積データの作成（現行 SetMitumoriTable）
SELECT * FROM f_yoyakusyosai WHERE ynendo = :ynendo AND yrenbn = :yrenbn ORDER BY ynendo, yrenbn, siyoub, sisecd, heyacd, yoyeda
