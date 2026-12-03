-- 現行 Act.DBAccess の Resources\f_bihinyoyakujyokyoSQL\f_bihinyoyakujyokyo_Insert.sql をそのまま写したもの（@名前 → :名前）
-- 2026-12-03 古屋さん依頼「No.11 予約詳細 区切り3（登録・取消）」
INSERT INTO 
  f_bihinyoyakujyokyo(
    taiymd,
	syosyb, 
	daibun, 
	chubun, 
	syobun, 
	kikacd, 
	hsiscd, 
	hheycd, 
    chozen, 
	gozen, 
	gogo, 
	yakan, 
	chogo, 
	rewymd, 
	entymd)
VALUES (
    :taiymd,
	:syosyb, 
	:daibun, 
	:chubun, 
	:syobun, 
	:kikacd, 
	:hsiscd, 
	:hheycd, 
    :chozen, 
	:gozen, 
	:gogo, 
	:yakan, 
	:chogo, 
	:rewymd, 
	:entymd);
