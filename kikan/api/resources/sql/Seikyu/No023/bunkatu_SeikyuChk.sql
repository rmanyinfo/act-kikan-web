-- 分割の子の請求があるか（現行 画面の Resources/f_seikyu_chk.sql。あれば前回と同じ分割方法に固定する）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り5c（請求分割）」
SELECT * FROM f_seikyu
WHERE snendo = :snendo AND srenbn = :srenbn AND seisyu = :seisyu AND bunkbn = 1
ORDER BY seieda
LIMIT 1
