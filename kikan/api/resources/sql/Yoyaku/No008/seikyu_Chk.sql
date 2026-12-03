-- 請求の種類の並び（現行 f_seikyu_chk：分割でない請求の種類を枝番の順に）
-- 2026-12-03 古屋さん依頼「施設予約（No.8）区切り1（表示）」
SELECT ARRAY_TO_STRING(ARRAY(SELECT a.seisyu FROM (SELECT DISTINCT t1.seieda, t1.seisyu FROM f_seikyu AS t1 WHERE t1.snendo = :snendo AND t1.srenbn = :srenbn AND t1.bunkbn = '0' ORDER BY t1.seieda) AS a), '|') AS jotai
