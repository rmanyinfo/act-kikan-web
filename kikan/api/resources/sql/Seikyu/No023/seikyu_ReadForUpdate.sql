-- 請求1件（行ロック）。削除・修正の前に読み直す
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り2（請求書の修正・削除）」
SELECT * FROM f_seikyu WHERE snendo = :snendo AND srenbn = :srenbn AND seieda = :seieda FOR UPDATE
