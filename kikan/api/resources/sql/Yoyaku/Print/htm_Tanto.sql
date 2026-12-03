-- 担当者名（現行 FormHenToriMouOut.OutPutHenkouTorikesi の文：担当者コード1 を 5 桁の文字にして m_code OPECD を読む）
-- 2026-12-03 古屋さん依頼「No.8・No.11 区切り6（帳票）」
Select m_code.nihong As 担当者名 FROM m_code WHERE cdsyu = 'OPECD' and  cd = :cd
