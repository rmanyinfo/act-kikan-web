-- 使用の開始日・終了日（現行 f_yoyakukyotu_GetStaymdEndymdTrn：取消（torflg=2）を除く予約詳細の最小・最大）
-- 2026-12-03 古屋さん依頼「施設予約（No.8）区切り1（表示）」
SELECT COALESCE(min(siyoub), 0) AS sta, COALESCE(max(siyoub), 0) AS ende FROM f_yoyakusyosai WHERE ynendo = :ynendo AND yrenbn = :yrenbn AND torflg <> 2
