-- キャン中の数（現行 f_yoyakusyosai_can_Read）
-- 2026-12-03 古屋さん依頼「施設予約（No.8）区切り1（表示）」
SELECT siyouh1, siyouh2, canflg1, canflg2, canflg3 FROM f_yoyakusyosai WHERE ynendo = :ynendo AND yrenbn = :yrenbn AND torflg <> 2
