-- 予約共通。現行 f_yoyakukyotuDAO.ReadYoyakuKyotu
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り1（表示）」
SELECT * FROM f_yoyakukyotu WHERE ynendo = :ynendo AND yrenbn = :yrenbn
