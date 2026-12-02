-- 分類/名称新規登録：その中分類の名称コードの最大（現行 frmZaSSAdd.read_Syobun）
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
SELECT max(cd) AS cd FROM m_code WHERE :cdfrom <= cd AND cd <= :cdto AND cdsyu = 'BIHSYB'
