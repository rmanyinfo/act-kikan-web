-- コードマスタ（現行 clsMaster.codeMstRead。pass は読まない）
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
SELECT cd, nihong, eisukn FROM m_code WHERE cdsyu = :cdsyu ORDER BY cd
