-- 連絡者の一覧（現行 f_tanto_RenRComboInit。並びは no）
-- 2026-12-03 古屋さん依頼「施設予約（No.8）区切り1（表示）」
SELECT no, renkj, renkn, rensyo, rentel, renfax, renkei, mail1, seikyujno FROM f_tanto WHERE kokcd = :kokcd AND delflg = '0' ORDER BY no
