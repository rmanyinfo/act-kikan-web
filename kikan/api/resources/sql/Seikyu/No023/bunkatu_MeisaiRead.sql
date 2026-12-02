-- 請求明細1行（行ロック。現行 f_seikyumeisai_read.sql）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り5c（請求分割）」
SELECT * FROM f_seikyumeisai WHERE snendo = :snendo AND srenbn = :srenbn AND seieda = :seieda AND recno = :recno FOR UPDATE
