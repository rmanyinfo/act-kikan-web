-- 顧客の更新。現行 Act.DBAccess m_kokyaku_Update.sql は全列を書いていたが、画面にない列は登録の直前に読み直した値を
-- そのまま書き戻していた（＝変わらない）。Web版は画面で扱う列だけを書く
-- 2026-12-02 古屋さん依頼「No.14 顧客登録の残りを作る」
UPDATE m_kokyaku
   SET gyocd = :gyocd, kokkj = :kokkj, kokkn = :kokkn, kokpst = :kokpst,
       addr1 = :addr1, addr2 = :addr2, addr3 = :addr3, addr4 = :addr4,
       daikj = :daikj, daikn = :daikn, daiyak = :daiyak, daikin = :daikin, daitel = :daitel, daifax = :daifax,
       mail1_1 = :mail1_1, genmcd = :genmcd, genmri = :genmri, jikocd = :jikocd, biko = :biko,
       rewtmd = :rewtmd, delflg = :delflg, ryucd = :ryucd, tantcd = :tantcd, otoflg = :otoflg, syuflg = :syuflg,
       kincd = :kincd, kinnm = :kinnm, sitecd = :sitecd, sitenm = :sitenm, kousyb = :kousyb, kouno = :kouno, koukn = :koukn,
       kokrya = :kokrya
 WHERE kokcd = :kokcd
