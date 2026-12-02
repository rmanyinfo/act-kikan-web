-- 部屋別使用料（現行 m_heyashiyoryoDAO.ReadHeyashiyoryo）
-- 2026-12-02 古屋さん依頼「料金計算の共通部分」
SELECT * FROM m_heyashiyoryo WHERE sisecd = :sisecd AND heyacd = :heyacd
