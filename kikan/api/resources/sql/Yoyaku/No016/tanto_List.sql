-- 連絡者の一覧（No.16：現行 f_tanto_RenRComboInit。No.8 と違い、消した連絡者（delflg）も出す。並びは no）
-- 2026-12-03 古屋さん依頼「見積：No.8「見積作成」・No.16 見積のみ登録（予約の残り）」
SELECT no, renkj, renkn, rensyo, rentel, renfax, renkei, mail1 FROM f_tanto WHERE kokcd = :kokcd ORDER BY no
