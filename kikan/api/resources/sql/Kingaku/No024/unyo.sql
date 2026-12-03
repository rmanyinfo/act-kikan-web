-- 運用条件（現行 m_unyojyokenDAO.ReadUnyojyoken(conn, "1")：消費税の率・適用日、財団の情報）
-- 2026-12-03 古屋さん依頼「お金：No.24 その他使用料」
SELECT * FROM m_unyojyoken WHERE recno = 1
