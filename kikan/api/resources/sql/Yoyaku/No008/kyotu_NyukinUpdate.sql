-- 予約共通の入金額を、登録の前に読んだ値に戻す（現行 KyotuTouroku の UPDATE）
-- 2026-12-03 古屋さん依頼「No.8 施設予約 区切り4（登録・新規作成）」
UPDATE f_yoyakukyotu SET nyukin = :nyukin
WHERE ynendo = :ynendo AND yrenbn = :yrenbn
