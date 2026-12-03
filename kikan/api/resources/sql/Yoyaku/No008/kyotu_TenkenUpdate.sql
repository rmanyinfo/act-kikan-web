-- 点検・弾込の登録で施設使用料を 0 にする（現行 SyosaiDispTouroku の 点検・弾込 の UPDATE）
-- 2026-12-03 古屋さん依頼「No.8 施設予約 区切り4（登録・新規作成）」
UPDATE f_yoyakukyotu SET kihonr = 0, skijyr = 0, gokeir = 0
WHERE ynendo = :ynendo AND yrenbn = :yrenbn
