-- 最新の見積番号（現行 f_mitumori_Read。件数も使う）
-- 2026-12-03 古屋さん依頼「施設予約（No.8）区切り1（表示）」
SELECT mituno FROM f_mitumori WHERE ynendo = :ynendo AND yrenbn = :yrenbn ORDER BY mituno DESC
