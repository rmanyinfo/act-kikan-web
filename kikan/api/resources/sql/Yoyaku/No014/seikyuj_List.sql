-- 請求先住所の一覧（連絡者入力の「請求先住所」・請求者住所の画面）。現行 Act.DBAccess f_seikyujyusyo_GetList.sql と同じ
-- 2026-12-02 古屋さん依頼「No.14 顧客登録の残りを作る」
SELECT * FROM f_seikyujyusyo WHERE kokcd = :kokcd ORDER BY seikyujno
