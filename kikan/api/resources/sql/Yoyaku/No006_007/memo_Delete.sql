-- 台帳メモの削除（現行 f_memoDAO.DeleteMemo → f_memo_Delete.sql）
-- 2026-12-03 古屋さん依頼「予約の残り No.6・7 台帳メモ」
DELETE FROM f_memo WHERE taiymd = :taiymd AND tkbn = :tkbn AND sisecd = :sisecd AND heyacd = :heyacd
