-- 現行 Act.DBAccess の Resources\f_bihinyoyakujyokyoSQL\f_bihinyoyakujyokyo_Update.sql をそのまま写したもの（@名前 → :名前）
-- 2026-12-03 古屋さん依頼「No.11 予約詳細 区切り3（登録・取消）」
UPDATE 
  f_bihinyoyakujyokyo
SET 
  chozen=:chozen,
  gozen=:gozen,
  gogo=:gogo,
  yakan=:yakan,
  chogo=:chogo,
  rewymd=:rewymd, 
  entymd=:entymd
WHERE 
  taiymd=:taiymd AND 
  syosyb=:syosyb AND 
  daibun=:daibun AND 
  chubun=:chubun AND 
  syobun=:syobun AND 
  kikacd=:kikacd AND 
  hsiscd=:hsiscd AND 
  hheycd=:hheycd;
