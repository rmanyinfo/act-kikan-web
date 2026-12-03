-- ご利用変更・取消の出力日（現行 ReadYoyaku：f_yoyakuhenko の hen_out = 4 の最新）
-- 2026-12-03 古屋さん依頼「施設予約（No.8）区切り1（表示）」
SELECT COALESCE(MAX(hen_ymdhms), '0') AS henkobi FROM f_yoyakuhenko WHERE ynendo = :ynendo AND yrenbn = :yrenbn AND hen_out = 4
