-- 諸室予約（現行：SELECT * FROM f_syoshituyoyaku … ORDER BY syosis,syohey,redno）
-- 2026-12-03 古屋さん依頼「見積：No.8「見積作成」・No.16 見積のみ登録（予約の残り）」：見積データの作成（現行 SetMitumoriTable）
SELECT * FROM f_syoshituyoyaku WHERE ynendo = :ynendo AND yrenbn = :yrenbn AND yoyeda = :yoyeda ORDER BY syosis, syohey, redno
