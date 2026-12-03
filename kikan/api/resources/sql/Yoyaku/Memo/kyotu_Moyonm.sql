-- 催事名（現行 f_yoyakukyotuDAO.ReadYoyakuKyotu の moyonm）
-- 2026-12-03 古屋さん依頼「予約の残り No.6・7 台帳メモ」
SELECT moyonm FROM f_yoyakukyotu WHERE ynendo = :ynendo AND yrenbn = :yrenbn
