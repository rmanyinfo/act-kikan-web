-- 請求明細の削除（現行 Act.DBAccess f_seikyumeisai_Delete.sql）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り2（請求書の修正・削除）」
DELETE FROM f_seikyumeisai WHERE snendo = :snendo AND srenbn = :srenbn AND seieda = :seieda
