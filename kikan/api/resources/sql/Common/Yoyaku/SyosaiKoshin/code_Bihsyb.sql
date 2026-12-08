-- 備品種別の名前（現行 m_codeDAO.ReadCodeTrn BIHSYB。pass は読まない）
-- 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）雑収入・設備備品」
SELECT nihong FROM m_code WHERE cdsyu = 'BIHSYB' AND cd = :cd
