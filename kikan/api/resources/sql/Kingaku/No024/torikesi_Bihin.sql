-- 確定取消：備品予約の削除（現行 SonotaKakuteiTorikesi）
-- 2026-12-03 古屋さん依頼「お金：No.24 その他使用料」
DELETE FROM f_bihinyoyaku WHERE ynendo = :ynendo AND yrenbn = :yrenbn
