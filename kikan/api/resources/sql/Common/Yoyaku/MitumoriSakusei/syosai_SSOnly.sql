-- サポートサービスだけの詳細（施設 99・部屋 9999）があるか（現行は「yrenbn = 番号AND」と空白なしでつないでいた）
-- 2026-12-03 古屋さん依頼「見積：No.8「見積作成」・No.16 見積のみ登録（予約の残り）」：見積データの作成（現行 SetMitumoriTable）
SELECT count(*) AS n FROM f_yoyakusyosai WHERE ynendo = :ynendo AND yrenbn = :yrenbn AND sisecd = '99' AND heyacd = '9999'
