-- 請求済額（現行 Act.DBAccess f_seikyu_GetSeisum.sql）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り2（請求書の修正・削除）」
SELECT COALESCE(sum(gokeis), 0) AS seisum FROM f_seikyu WHERE snendo = :snendo AND srenbn = :srenbn
