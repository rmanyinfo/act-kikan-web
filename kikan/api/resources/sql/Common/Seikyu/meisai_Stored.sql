-- 保存されている請求明細（照合用）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り2b（請求書作成）」：請求明細の組み立てに使う
SELECT * FROM f_seikyumeisai WHERE snendo = :snendo AND srenbn = :srenbn AND seieda = :seieda ORDER BY recno
