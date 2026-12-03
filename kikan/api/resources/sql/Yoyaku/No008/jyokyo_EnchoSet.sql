-- 延長の印を付ける（現行 SyosaiDispTouroku の UPDATE。@COL は men1〜aen3 のどれか：呼ぶ側で決まった名前だけを入れる）
-- 2026-12-03 古屋さん依頼「No.8 施設予約 区切り4（登録・新規作成）」
UPDATE f_yoyakujyokyo SET @COL = 1 WHERE taiymd = :taiymd and sisecd = :sisecd and heyacd = :heyacd
