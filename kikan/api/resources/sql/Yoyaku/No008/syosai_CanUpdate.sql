-- 予約詳細のキャンセル待ちの印を書く（現行 My.Resources.f_yoyakusyosai_can_Update：canflg1〜3・rewymd）
-- 2026-12-03 古屋さん依頼「No.8 施設予約 区切り4c（予約取消）」
UPDATE f_yoyakusyosai SET canflg1 = :canflg1, canflg2 = :canflg2, canflg3 = :canflg3, rewymd = :rewymd
WHERE ynendo = :ynendo AND yrenbn = :yrenbn AND yoyeda = :yoyeda
