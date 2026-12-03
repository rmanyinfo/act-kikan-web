-- 予約共通の使用開始日・終了日（現行 SyosaiDispTouroku の最後の UPDATE）
-- 2026-12-03 古屋さん依頼「No.8 施設予約 区切り4（登録・新規作成）」
UPDATE f_yoyakukyotu SET staymd = :staymd, endymd = :endymd
WHERE ynendo = :ynendo AND yrenbn = :yrenbn
