-- 備品予約のその他（現行 f_bihinyoyaku_ReadListZatu.sql：大分類 88）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り2b（請求書作成）」：請求明細の組み立てに使う
SELECT * FROM f_bihinyoyaku
WHERE daibun = '88' AND ynendo = :ynendo AND yrenbn = :yrenbn AND yoyeda = :yoyeda
ORDER BY daibun, chubun, syobun
