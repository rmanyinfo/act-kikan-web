-- 現行 Act.DBAccess の Resources\f_syoshituyoyakuSQL\f_syoshituyoyaku_GetSyoshituSiyouGokei.sql をそのまま写したもの（@名前 → :名前）
-- 2026-12-03 古屋さん依頼「No.11 予約詳細 区切り3（登録・取消）」
SELECT COALESCE(sum(siyour),0) AS 合計 FROM f_syoshituyoyaku
WHERE ynendo = :ynendo AND yrenbn = :yrenbn AND yoyeda = :yoyeda
