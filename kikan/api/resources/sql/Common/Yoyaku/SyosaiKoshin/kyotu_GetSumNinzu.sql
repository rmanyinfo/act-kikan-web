-- 現行 Act.DBAccess の Resources\f_yoyakukyotuSQL\f_yoyakukyotu_GetSumNinzu.sql をそのまま写したもの（@名前 → :名前）
-- 2026-12-03 古屋さん依頼「No.11 予約詳細 区切り3（登録・取消）」
SELECT COALESCE(sum(ninzu1),0) + COALESCE(sum(ninzu2),0) + COALESCE(sum(ninzu3),0) AS 人数 FROM f_yoyakusyosai
WHERE ynendo = :ynendo AND yrenbn = :yrenbn AND torflg != 2
