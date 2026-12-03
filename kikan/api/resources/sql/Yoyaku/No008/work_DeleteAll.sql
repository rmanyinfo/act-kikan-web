-- 作業用の予約詳細を全部消す（現行 DeleteWorkData。現行は sdhms だけで消す。Web版はログインした人の分だけ）
-- 2026-12-03 古屋さん依頼「No.8 施設予約 区切り4（登録・新規作成）」
DELETE FROM w_yoyakusyosai WHERE sdhms = :sdhms AND opeid = :opeid
