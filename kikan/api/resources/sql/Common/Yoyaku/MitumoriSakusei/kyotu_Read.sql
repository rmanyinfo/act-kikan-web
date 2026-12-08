-- 予約共通（現行 f_yoyakukyotuDAO.ReadYoyakuKyotu）
-- 2026-12-03 古屋さん依頼「見積：No.8「見積作成」・No.16 見積のみ登録（予約の残り）」：見積データの作成（現行 SetMitumoriTable）
SELECT * FROM f_yoyakukyotu WHERE ynendo = :ynendo AND yrenbn = :yrenbn
