-- 現行 Act.DBAccess の Resources\f_syoshituyoyakuSQL\f_syoshituyoyaku_Update.sql をそのまま写したもの（@名前 → :名前）
-- 2026-12-03 古屋さん依頼「No.11 予約詳細 区切り3（登録・取消）」
UPDATE f_syoshituyoyaku
   SET  syosis=:syosis, syohey=:syohey, statim=:statim, 
       endtim=:endtim, gaisen=:gaisen, siyour=:siyour, rewymd=:rewymd, entymd=:entymd
 WHERE ynendo=:ynendo AND yrenbn=:yrenbn AND yoyeda=:yoyeda AND redno=:redno;
