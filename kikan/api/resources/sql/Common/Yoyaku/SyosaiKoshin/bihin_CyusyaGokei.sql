-- 現行 Act.DBAccess の Resources\f_bihinyoyakuSQL\f_bihinyoyaku_GetCyusyaSiyouGokei.sql をそのまま写したもの（@名前 → :名前）
-- 2026-12-03 古屋さん依頼「No.11 予約詳細 区切り3（登録・取消）」
SELECT COALESCE(sum(bihryo),0) AS 合計 FROM f_bihinyoyaku
WHERE ynendo = :ynendo AND yrenbn = :yrenbn AND yoyeda = :yoyeda AND daibun = '88' AND chubun = '05'
