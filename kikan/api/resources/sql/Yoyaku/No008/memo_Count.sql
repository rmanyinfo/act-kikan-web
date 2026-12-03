-- 台帳メモの有無（現行 ReadYoyaku の f_memo_Read：時間帯 A・P・N ごと）
-- 2026-12-03 古屋さん依頼「施設予約（No.8）区切り1（表示）」
SELECT count(*) FILTER (WHERE tkbn = 'A') AS a, count(*) FILTER (WHERE tkbn = 'P') AS p, count(*) FILTER (WHERE tkbn = 'N') AS n
FROM f_memo WHERE sisecd = :sisecd AND heyacd = :heyacd AND taiymd = :taiymd
