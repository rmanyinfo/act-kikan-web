-- 作業用の予約詳細を1件消す（現行 SyosaiDispTouroku：予約詳細に書いたあと）
-- 2026-12-03 古屋さん依頼「No.8 施設予約 区切り4（登録・新規作成）」
DELETE FROM w_yoyakusyosai WHERE sdhms = :sdhms AND opeid = :opeid AND yoyeda = :yoyeda
