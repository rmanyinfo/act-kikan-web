-- 現行 m_shisetuDAO.ReadShisetuList（施設コードから施設名を引くため）。2026-12-04 古屋さん依頼「一覧：No.58 補償金請求明細」
SELECT sisecd, sisenm FROM m_shisetu ORDER BY sisecd
