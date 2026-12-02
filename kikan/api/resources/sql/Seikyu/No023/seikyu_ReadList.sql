-- 予約の請求一覧。現行 画面の Resources/f_seikyu_ReadList.sql
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り1（表示）」
SELECT * FROM f_seikyu
WHERE snendo = :snendo AND srenbn = :srenbn
ORDER BY seieda
