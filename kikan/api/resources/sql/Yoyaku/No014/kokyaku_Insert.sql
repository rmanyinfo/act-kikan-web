-- 顧客の追加。現行 Act.DBAccess m_kokyaku_Insert.sql と同じ列。
-- 画面にない列（旧連絡者 renkj_1〜5、ninzu、gengo など）は、現行で多い値（文字は空、数字は 0）を入れる
-- 2026-12-02 古屋さん依頼「No.14 顧客登録の残りを作る」
INSERT INTO m_kokyaku(
            gyocd, kokcd, kokkj, kokkn, kokpst, addr1, addr2, addr3,
            addr4, ninzu, daikj, daikn, daiyak, daiyra, daikin, daitel,
            daifax, renkj_1, renkn_1, rensyo_1, rentel_1, renfax_1,
            renkei_1, mail1_1, mail2_1, renkj_2, renkn_2, rensyo_2, rentel_2,
            renfax_2, renkei_2, mail1_2, mail2_2, renkj_3, renkn_3, rensyo_3, rentel_3,
            renfax_3, renkei_3, mail1_3, mail2_3, renkj_4, renkn_4, rensyo_4, rentel_4,
            renfax_4, renkei_4, mail1_4, mail2_4, renkj_5, renkn_5, rensyo_5, rentel_5,
            renfax_5, renkei_5, mail1_5, mail2_5, genmcd, genmri,
            gengo, birymd, seibet, jikocd, biko, biko2, endymd, nexymd, kenkn1,
            kenkn2, rewtmd, entymd, delflg, sftnflg, ryucd, tantcd, otoflg, syuflg,
            kincd, kinnm, sitecd, sitenm, kousyb, kouno, koukn, kokrya )
    VALUES (
            :gyocd, :kokcd, :kokkj, :kokkn, :kokpst, :addr1, :addr2, :addr3,
            :addr4, 0, :daikj, :daikn, :daiyak, 0, :daikin, :daitel,
            :daifax, '', '', '', '', '',
            '', :mail1_1, '', '', '', '', '',
            '', '', '', '', '', '', '', '',
            '', '', '', '', '', '', '', '',
            '', '', '', '', '', '', '', '',
            '', '', '', '', :genmcd, :genmri,
            '', 0, '', :jikocd, :biko, '', :endymd, :nexymd, '',
            '', :rewtmd, :entymd, :delflg, :sftnflg, :ryucd, :tantcd, :otoflg, :syuflg,
            :kincd, :kinnm, :sitecd, :sitenm, :kousyb, :kouno, :koukn, :kokrya )
