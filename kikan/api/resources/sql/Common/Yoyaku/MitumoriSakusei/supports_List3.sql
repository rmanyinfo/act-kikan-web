-- サポートサービス（現行 f_supports_ReadList3.sql：取消でないもの）
-- 2026-12-03 古屋さん依頼「見積：No.8「見積作成」・No.16 見積のみ登録（予約の残り）」：見積データの作成（現行 SetMitumoriTable）
SELECT * FROM f_supports WHERE ynendo = :ynendo AND yrenbn = :yrenbn AND torflg = 0 ORDER BY tsymd, cdsvn
