-- 入金の領収書発行済（現行 ReadNyukin の ryosyu・ryoeda）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り5（帳票）」
SELECT ryosyu, ryoeda FROM f_nyukin WHERE nnendo = :nnendo AND nrenbn = :nrenbn
