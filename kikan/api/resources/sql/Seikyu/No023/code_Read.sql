-- コード1件（削除者の名前 OPECD）。現行 m_codeDAO.ReadCode。pass は読まない
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り1（表示）」
SELECT nihong FROM m_code WHERE cdsyu = :cdsyu AND cd = :cd
