-- 連絡者の一覧。現行 Act.DBAccess f_tanto_GetList.sql と同じ
-- 2026-12-02 古屋さん依頼「顧客（登録・照会）を作る」
SELECT * FROM f_tanto WHERE kokcd = :kokcd ORDER BY no
