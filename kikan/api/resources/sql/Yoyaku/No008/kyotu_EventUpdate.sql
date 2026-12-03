-- イベント済み（現行 btnChkEvent_Click）：本予約（4）ならイベント済み（5）にしてkaritb に今日の日付を、
-- イベント済み（5）なら本予約（4）に戻して karitb を 0 にする
-- 2026-12-04 古屋さん依頼「No.8 施設予約の残り（イベント済み）」
UPDATE f_yoyakukyotu SET karitb = :karitb, dankai = :dankai
WHERE ynendo = :ynendo AND yrenbn = :yrenbn
