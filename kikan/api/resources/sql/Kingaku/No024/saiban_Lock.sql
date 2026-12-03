-- 採番の最終値（トランザクションの中で FOR UPDATE。現行 m_saibankanriDAO.ReadSaibankanriTrn）
-- 2026-12-03 古屋さん依頼「お金：No.24 その他使用料」
SELECT newno, maxno, siyouy FROM m_saibankanri WHERE saisyu = :saisyu FOR UPDATE
