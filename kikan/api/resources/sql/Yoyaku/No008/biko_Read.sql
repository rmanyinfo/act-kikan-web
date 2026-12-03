-- 応対履歴（現行 f_yoyakuBiko_Read。区分 0 は全部。並びは :desc で昇順・降順）
-- 2026-12-03 古屋さん依頼「施設予約（No.8）区切り1（表示）」
SELECT a.biko FROM f_yoyakubiko AS a WHERE a.yoyano = :yoyano AND (:bikokb = 0 OR a.bikokb = :bikokb2)
ORDER BY CASE WHEN :desc = 0 THEN a.updymd END ASC, CASE WHEN :desc2 = 0 THEN a.bikokb END ASC, CASE WHEN :desc3 = 1 THEN a.updymd END DESC, CASE WHEN :desc4 = 1 THEN a.bikokb END DESC
