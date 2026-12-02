-- 編集中データの一覧。現行 dispchk の readData（SELECT * FROM f_dispchk ORDER BY yoybn）
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
SELECT yoybn, loginid, loginname, entymd, enttim FROM f_dispchk ORDER BY yoybn
