-- 郵便番号検索。現行 Act.DBAccess m_post_Read.sql（SELECT * FROM m_post WHERE newpst = @newpst）。使う列だけ読む
-- 2026-12-02 古屋さん依頼「No.14 顧客登録の残りを作る」
SELECT newpst, adrkj1, adrkj2, adrkj3 FROM m_post WHERE newpst = :newpst
