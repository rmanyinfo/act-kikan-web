-- 担当者名（現行 m_codeDAO.ReadCode の OPECD。名前だけ読む）
-- 2026-12-04 古屋さん依頼「台帳も作って」（No.5 予約台帳 区切り1）
SELECT nihong FROM m_code WHERE cdsyu = 'OPECD' AND cd = :cd
