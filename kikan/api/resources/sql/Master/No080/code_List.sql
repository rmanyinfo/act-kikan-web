-- 使用目的コード（MOKUCD）・使用形態コード（REISYB）のコンボ。現行 siyoMokuCodeGet・keitaiCodeGet（pass は読まない）
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
SELECT cd, nihong FROM m_code WHERE cdsyu = :cdsyu ORDER BY cd
