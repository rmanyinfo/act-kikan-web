-- サポートサービス（現行 SShac_chk：取消でない件数と、発注していない件数）
-- 2026-12-03 古屋さん依頼「施設予約（No.8）区切り1（表示）」
SELECT count(*) AS n, count(*) FILTER (WHERE hacymd = 0) AS mihac FROM f_supports WHERE torflg = '0' AND ynendo = :ynendo AND yrenbn = :yrenbn
