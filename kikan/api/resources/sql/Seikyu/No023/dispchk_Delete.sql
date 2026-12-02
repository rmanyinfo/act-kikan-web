-- 自分の編集中の印を消す。現行 f_dispchkDAO.FuncDispchkDelete
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り1（表示）」
DELETE FROM f_dispchk WHERE entymd = :entymd AND enttim = :enttim AND loginid = :loginid AND yoybn = :yoybn
