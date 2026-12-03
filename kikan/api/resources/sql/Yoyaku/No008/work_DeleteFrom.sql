-- 重なった作業用の予約詳細と、それより後の枝番を消す（現行 SyosaiWORKLIST_DELETE）
-- 2026-12-03 古屋さん依頼「No.8 施設予約 区切り4（登録・新規作成）」
DELETE FROM w_yoyakusyosai WHERE sdhms = :sdhms AND opeid = :opeid AND ynendo = :ynendo AND yrenbn = :yrenbn AND yoyeda >= :yoyeda
