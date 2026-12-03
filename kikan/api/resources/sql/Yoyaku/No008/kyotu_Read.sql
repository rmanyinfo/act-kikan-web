-- 予約共通（現行 f_yoyakukyotuDAO.ReadYoyakuKyotu）
-- 2026-12-03 古屋さん依頼「施設予約（No.8）区切り1（表示）」
SELECT * FROM f_yoyakukyotu WHERE ynendo = :ynendo AND yrenbn = :yrenbn
