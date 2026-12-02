-- 請求1件の入金一覧。現行 FuncF_NYUKIN_Read（f_nyukinDAO.ReadNyukinList）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り1（表示）」
SELECT * FROM f_nyukin
WHERE snendo = :snendo AND srenbn = :srenbn AND seieda = :seieda
ORDER BY nnendo, nrenbn
