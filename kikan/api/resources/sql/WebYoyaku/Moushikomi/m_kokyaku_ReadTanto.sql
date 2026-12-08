-- 現行 RV0004：管理者向けメールの住所・代表者名・担当者名（基幹 DB。読むだけ）
SELECT * FROM m_kokyaku LEFT JOIN f_tanto ON m_kokyaku.kokcd = f_tanto.kokcd AND f_tanto.no = 1 WHERE m_kokyaku.kokcd = :kokcd
