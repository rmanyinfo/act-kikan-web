-- 予約共通（現行 f_yoyakukyotuDAO.ReadYoyakuKyotu）。台帳で使う列だけ
-- 2026-12-04 古屋さん依頼「台帳も作って」（No.5 予約台帳 区切り1）
SELECT ynendo, yrenbn, dankai, moyonm, moyorya, kokcd, kokkj, kokrya, ryukbn, wentymd, wenthms, tantcd1
FROM f_yoyakukyotu WHERE ynendo = :ynendo AND yrenbn = :yrenbn
