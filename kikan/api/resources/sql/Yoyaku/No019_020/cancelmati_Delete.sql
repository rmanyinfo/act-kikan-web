-- キャンセル待ちの削除（現行 btnDel_Click の DELETE）
-- 2026-12-03 古屋さん依頼「予約の残り No.19・20 キャンセル待ち」
DELETE FROM f_cancelmati WHERE enttim = :enttim
