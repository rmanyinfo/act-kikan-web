-- 取消理由・充当先予約番号の更新（現行 f_nyukin_UpdateTKriyu.sql）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り3（入金・取消入金）」
UPDATE f_nyukin SET torkbn = :torkbn, jyoyano = :jyoyano WHERE nnendo = :nnendo AND nrenbn = :nrenbn
