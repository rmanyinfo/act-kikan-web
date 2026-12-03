-- 採番の最終値の更新（現行 m_saibankanriDAO.UpdateSaibankanri）
-- 2026-12-03 古屋さん依頼「お金：No.24 その他使用料」
UPDATE m_saibankanri SET newno = :newno, rewymd = :rewymd WHERE saisyu = :saisyu
