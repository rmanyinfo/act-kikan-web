-- 編集中の印を書く。現行 f_dispchkDAO.FuncDispchkAddNew
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り1（表示）」
INSERT INTO f_dispchk (entymd, enttim, loginid, loginname, yoybn)
VALUES (:entymd, :enttim, :loginid, :loginname, :yoybn)
