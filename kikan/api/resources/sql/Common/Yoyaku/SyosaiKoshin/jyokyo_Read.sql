-- 現行 Act.DBAccess の Resources\f_yoyakujyokyoSQL\f_yoyakujyokyo_Read.sql をそのまま写したもの（@名前 → :名前）
-- 2026-12-03 古屋さん依頼「No.11 予約詳細 区切り3（登録・取消）」
SELECT * FROM f_yoyakujyokyo
WHERE taiymd = :taiymd AND sisecd = :sisecd AND heyacd = :heyacd
