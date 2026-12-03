-- ネット・工事（現行 f_yoyakusyosai_net_read）
-- 2026-12-03 古屋さん依頼「施設予約（No.8）区切り1（表示）」
SELECT yoyeda, net, kkg FROM f_yoyakusyosai WHERE ynendo = :ynendo AND yrenbn = :yrenbn AND torflg = '0' ORDER BY yoyeda
