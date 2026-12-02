-- 分割元の請求明細1行の削除（現行 f_seikyumeisai_delete.sql）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り5c（請求分割）」
DELETE FROM f_seikyumeisai WHERE snendo = :snendo AND srenbn = :srenbn AND seieda = :seieda AND recno = :recno
