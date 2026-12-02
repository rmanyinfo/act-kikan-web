-- 連絡者の追加。現行 Act.DBAccess f_tanto_Insert.sql と同じ
-- 2026-12-02 古屋さん依頼「No.14 顧客登録の残りを作る」
INSERT INTO f_tanto(
            kokcd, no, renkj, renkn, rensyo, rentel, renfax, renkei, mail1, mail2, rewymd, entymd, delflg, seikyujno )
    VALUES (
            :kokcd, :no, :renkj, :renkn, :rensyo, :rentel, :renfax, :renkei, :mail1, :mail2, :rewymd, :entymd, :delflg, :seikyujno )
