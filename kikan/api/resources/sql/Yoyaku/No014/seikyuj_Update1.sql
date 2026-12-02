-- 顧客名・カナ・住所が変わったとき、請求先住所 No.1 も合わせる。現行 FormKokyakuTouroku の f_seikyujyusyo_update2.sql
-- 2026-12-02 古屋さん依頼「No.14 顧客登録の残りを作る」
UPDATE f_seikyujyusyo SET
  kokpst = :kokpst, addr1 = :addr1, addr2 = :addr2, addr3 = :addr3, addr4 = :addr4,
  seikj = :seikj, seikn = :seikn, rewymd = :rewymd
WHERE kokcd = :kokcd AND seikyujno = 1
