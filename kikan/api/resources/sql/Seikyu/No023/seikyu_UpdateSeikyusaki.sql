-- 請求情報修正（現行 btnSregist の更新：f_seikyuDAO.UpdateSeikyu）。現行は読み直した行を全部書き戻すが、変えるのは請求者・住所・電話・請求日・納期・更新日だけ
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り2（請求書の修正・削除）」
UPDATE f_seikyu
   SET seikj = :seikj, seikn = :seikn, seitel = :seitel, seipst = :seipst,
       addr1 = :addr1, addr2 = :addr2, addr3 = :addr3, addr4 = :addr4,
       seikyb = :seikyb, nouki = :nouki, rewymd = :rewymd
 WHERE snendo = :snendo AND srenbn = :srenbn AND seieda = :seieda
