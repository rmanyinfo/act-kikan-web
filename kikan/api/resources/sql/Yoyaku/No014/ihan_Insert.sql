-- 違反の追加。現行 Act.DBAccess f_ihan_Insert.sql と同じ
-- 2026-12-02 古屋さん依頼「No.14 顧客登録の残りを作る」
INSERT INTO f_ihan(kokcd, renban, entymd, jikocd, biko, entname, updname)
           VALUES (:kokcd, :renban, :entymd, :jikocd, :biko, :entname, :updname)
