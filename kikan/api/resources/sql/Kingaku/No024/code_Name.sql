-- 備品の名前（現行 m_codeDAO.ReadCodeTrn(BIHSYB)）
-- 2026-12-03 古屋さん依頼「お金：No.24 その他使用料」
SELECT nihong FROM m_code WHERE cdsyu = :cdsyu AND cd = :cd
