-- 施設の分割部屋の全部（現行 m_bunkatuheyaDAO.ReadBunkatuheyaList）
-- 2026-12-03 古屋さん依頼「施設予約（No.8）区切り1（表示）」
SELECT * FROM m_bunkatuheya WHERE sisecd = :sisecd
