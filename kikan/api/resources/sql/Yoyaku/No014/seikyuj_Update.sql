-- 請求先住所の更新（請求者住所の画面）。現行 FormSeikyuJyusyoTourokuSub の f_seikyujyusyo_update.sql
-- 2026-12-02 古屋さん依頼「No.14 顧客登録の残りを作る」
UPDATE f_seikyujyusyo SET
  kokpst = :kokpst, addr1 = :addr1, addr2 = :addr2, addr3 = :addr3, addr4 = :addr4,
  seikj = :seikj, seikn = :seikn, seitel = :seitel, rewymd = :rewymd, entymd = :entymd, delflg = :delflg
WHERE kokcd = :kokcd AND seikyujno = :seikyujno
