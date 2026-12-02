-- 領収書番号を入れる（現行 f_nyukin_UpdateRyono.sql。初回発行のとき）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り5（帳票）」
UPDATE f_nyukin SET ryono = :ryono, ryosyu = 1 WHERE nnendo = :nnendo AND nrenbn = :nrenbn
