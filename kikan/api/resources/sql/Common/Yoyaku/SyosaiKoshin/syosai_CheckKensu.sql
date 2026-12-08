-- 現行 Act.DBAccess の Resources\f_yoyakusyosaiSQL\f_yoyakusyosai_CheckKensu.sql をそのまま写したもの（@名前 → :名前）
-- 2026-12-03 古屋さん依頼「No.11 予約詳細 区切り3（登録・取消）」
SELECT count(*) AS 件数 FROM f_yoyakusyosai 
WHERE ynendo = :ynendo AND yrenbn = :yrenbn AND torflg != 2
