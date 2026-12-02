-- 諸室の使用料（現行 tankaSiryoBikoSet の SQL。最後の行を使う）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り2b（請求書作成）」：請求明細の組み立てに使う
SELECT siyour FROM f_syoshituyoyaku
WHERE ynendo = :ynendo AND yrenbn = :yrenbn AND yoyeda = :yoyeda AND syosis = :syosis AND syohey = :syohey
