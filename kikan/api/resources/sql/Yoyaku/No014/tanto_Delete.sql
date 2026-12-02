-- 連絡者の全削除（このあと画面の一覧を入れ直す）。現行 Act.DBAccess f_tanto_Delete.sql と同じ
-- 2026-12-02 古屋さん依頼「No.14 顧客登録の残りを作る」
DELETE FROM f_tanto WHERE kokcd = :kokcd
