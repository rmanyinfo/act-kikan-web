-- 請求済額（現行 f_seikyu_sum）
-- 2026-12-03 古屋さん依頼「施設予約（No.8）区切り1（表示）」
SELECT COALESCE(SUM(f_seikyu.gokeis), 0) AS seikyuzg FROM f_seikyu WHERE snendo = :snendo AND srenbn = :srenbn
