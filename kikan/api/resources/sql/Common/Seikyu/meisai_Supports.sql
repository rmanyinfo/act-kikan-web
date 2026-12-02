-- サポートサービス（現行 f_supports_ReadList2.sql）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り2b（請求書作成）」：請求明細の組み立てに使う
SELECT * FROM f_supports WHERE ynendo = :ynendo AND yrenbn = :yrenbn ORDER BY tsymd, cdsvn
