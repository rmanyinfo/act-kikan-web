-- 入金1件。現行 f_nyukinDAO.ReadNyukin
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り1（表示）」
SELECT * FROM f_nyukin WHERE nnendo = :nnendo AND nrenbn = :nrenbn
