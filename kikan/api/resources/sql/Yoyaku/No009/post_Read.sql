-- No.9 サポートサービス入力：郵便番号（現行 txtZipNum_TextChanged：m_postDAO.ReadPost）
-- 2026-12-03 古屋さん依頼「予約の残り No.9 サポートサービス入力」
SELECT adrkj1, adrkj2, adrkj3 FROM m_post WHERE newpst = :newpst LIMIT 1
