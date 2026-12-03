-- 写し元：resources/sql/Yoyaku/SyosaiKoshin/bihin_Insert.sql（No.24 その他使用料の確定で使う。2026-12-03 古屋さん依頼「お金：No.24 その他使用料」）
-- 現行 Act.DBAccess の Resources\f_bihinyoyakuSQL\f_bihinyoyaku_Insert.sql をそのまま写したもの（@名前 → :名前）
-- 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）雑収入・設備備品」
INSERT INTO f_bihinyoyaku(
            ynendo, yrenbn, yoyeda, bihtbn, syosyb, daibun, chubun, syobun, 
            kikacd, hsiscd, hheycd, chozen, gozen, gogo, yakan, chogo, gokei, 
            bihryo, uketuk, saisyu, jitflg, bihkbn, rewymd, entymd, jitusu, 
            genmcd, genmri, tanka, kakina, kakinp, kakinn, kakinc)
    VALUES (:ynendo, :yrenbn, :yoyeda, :bihtbn, :syosyb, :daibun, :chubun, :syobun, 
            :kikacd, :hsiscd, :hheycd, :chozen, :gozen, :gogo, :yakan, :chogo, :gokei, 
            :bihryo, :uketuk, :saisyu, :jitflg, :bihkbn, :rewymd, :entymd, :jitusu, 
            :genmcd, :genmri, :tanka, :kakina, :kakinp, :kakinn, :kakinc)
