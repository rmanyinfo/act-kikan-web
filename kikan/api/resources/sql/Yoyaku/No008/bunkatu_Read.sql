-- 分割部屋（現行 m_bunkatuheyaDAO.ReadBunkatuheya）
-- 2026-12-03 古屋さん依頼「施設予約（No.8）区切り1（表示）」
SELECT * FROM m_bunkatuheya WHERE sisecd = :sisecd AND heyacd = :heyacd
