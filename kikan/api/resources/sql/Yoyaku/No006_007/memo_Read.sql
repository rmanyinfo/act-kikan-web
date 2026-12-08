-- 台帳メモ 1 件（現行 f_memoDAO.ReadMemo → f_memo_Read.sql）
-- 2026-12-03 古屋さん依頼「予約の残り No.6・7 台帳メモ」
SELECT * FROM f_memo WHERE taiymd = :taiymd AND tkbn = :tkbn AND sisecd = :sisecd AND heyacd = :heyacd
