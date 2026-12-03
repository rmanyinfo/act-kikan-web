-- 駐車券の合計（現行 PKGoukei の f_bihinyoyaku_CyusyaKenSUM：大分類 88・中分類 05）
-- 2026-12-03 古屋さん依頼「施設予約（No.8）区切り2（予約詳細 No.11 の表示）」
SELECT COALESCE(sum(bihryo), 0) AS gokei, count(*) AS n FROM f_bihinyoyaku
WHERE ynendo = :ynendo AND yrenbn = :yrenbn AND yoyeda = :yoyeda AND daibun = '88' AND chubun = '05'
