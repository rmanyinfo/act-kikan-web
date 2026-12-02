-- 違反の一覧（現行 Act.DBAccess f_ihan_GetIhanList.sql と同じ）
-- 2026-12-02 古屋さん依頼「No.14 顧客登録の残りを作る」
SELECT * FROM f_ihan WHERE kokcd = :kokcd ORDER BY renban
