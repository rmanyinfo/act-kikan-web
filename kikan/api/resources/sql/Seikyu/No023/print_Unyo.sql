-- 運用条件（現行 m_unyojyokenDAO.ReadUnyojyoken(conn, "1")：口座・財団の情報）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り5（帳票）」
SELECT * FROM m_unyojyoken WHERE recno = 1
