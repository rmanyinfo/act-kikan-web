-- 提携企業（現行 m_codeDAO.GetCodeList2 の TKIGYO）
-- 2026-12-04 古屋さん依頼「サポート：No.37 サポートサービス発注」
SELECT cd, nihong FROM m_code WHERE cdsyu = 'TKIGYO' ORDER BY cd
