-- 予約詳細（現行 f_yoyakusyosai_ReadListSisetu.sql）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り2b（請求書作成）」：請求明細の組み立てに使う
SELECT * FROM f_yoyakusyosai WHERE ynendo = :ynendo AND yrenbn = :yrenbn ORDER BY ynendo, yrenbn, siyoub, sisecd, heyacd
