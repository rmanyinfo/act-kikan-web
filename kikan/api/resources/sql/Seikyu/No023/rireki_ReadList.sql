-- 削除された請求（請求履歴）。現行 Resources/f_seikyu_rireki_ReadList.sql
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り1（表示）」
SELECT * FROM f_seikyu_rireki
WHERE snendo = :snendo AND srenbn = :srenbn
ORDER BY seieda
