-- 応対備考の一覧（現行 FormBikoOT_UPD の f_yoyakuBiko_Read。区分 0 は全部。並びは :desc で昇順・降順）
-- 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）応対編集」
SELECT a.bikokb, a.entymd, a.enthms, a.tantcd, a.biko, a.updymd
FROM f_yoyakubiko AS a
WHERE a.yoyano = :yoyano AND (:bikokb = 0 OR a.bikokb = :bikokb2)
ORDER BY CASE WHEN :desc = 0 THEN a.updymd END ASC, CASE WHEN :desc2 = 0 THEN a.bikokb END ASC, CASE WHEN :desc3 = 1 THEN a.updymd END DESC, CASE WHEN :desc4 = 1 THEN a.bikokb END DESC
