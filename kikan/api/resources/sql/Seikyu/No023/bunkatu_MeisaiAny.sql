-- 請求明細が1行でもあるか（現行 f_seikyumeisai_chk0.sql。あれば内訳指定で分割済み）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り5c（請求分割）」
SELECT 1 AS ari FROM f_seikyumeisai WHERE snendo = :snendo AND srenbn = :srenbn AND seieda = :seieda LIMIT 1
