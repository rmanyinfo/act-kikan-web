-- 顧客の次の予約（使用開始日が今日以降・段階 4 の、いちばん早い使用開始日）。現行 KyotuTouroku の SELECT（先頭の1行だけ使う）
-- 2026-12-03 古屋さん依頼「No.8 施設予約 区切り4（登録・新規作成）」
SELECT staymd FROM f_yoyakukyotu
WHERE kokcd = :kokcd AND staymd >= :today AND dankai = '4'
ORDER BY staymd
LIMIT 1
