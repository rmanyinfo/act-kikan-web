-- コードの名前（現行 m_codeDAO.ReadCode）
-- 2026-12-03 古屋さん依頼「施設予約（No.8）区切り1（表示）」
SELECT nihong FROM m_code WHERE cdsyu = :cdsyu AND cd = :cd
