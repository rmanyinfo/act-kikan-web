-- 請求明細の調整額（現行 f_seikyumeisai_chk2.sql：bisykb が2つのどちらかの使用料の合計）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り3（入金・取消入金）」
SELECT sum(siryo) AS siryo FROM f_seikyumeisai
WHERE snendo = :snendo AND srenbn = :srenbn AND seieda = :seieda AND (bisykb = :bisykb1 OR bisykb = :bisykb2)
