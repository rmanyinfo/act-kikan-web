-- 新規登録のとき、請求先住所 No.1 を顧客の住所で作る。現行 FormKokyakuTouroku の f_seikyujyusyo_Insert.sql
-- （現行は値を文字列の置換で埋め込んでいた。Web版はバインド）
-- 2026-12-02 古屋さん依頼「No.14 顧客登録の残りを作る」
INSERT INTO f_seikyujyusyo(
            kokcd, seikyujno, kokpst, addr1, addr2, addr3, addr4, seikj, seikn, seitel, rewymd, entymd, delflg )
    VALUES (
            :kokcd, 1, :kokpst, :addr1, :addr2, :addr3, :addr4, :seikj, :seikn, '', :rewymd, :entymd, '0' )
