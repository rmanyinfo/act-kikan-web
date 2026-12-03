-- 作業用の予約詳細の1件（現行 SyosaiDispTouroku の SELECT * FROM w_yoyakusyosai）
-- 2026-12-03 古屋さん依頼「No.8 施設予約 区切り4（登録・新規作成）」
SELECT * FROM w_yoyakusyosai WHERE sdhms = :sdhms AND opeid = :opeid AND yoyeda = :yoyeda
