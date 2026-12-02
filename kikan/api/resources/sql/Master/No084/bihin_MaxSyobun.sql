-- 小分類の最大（現行 syobn_Maximum）
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
SELECT MAX(syobun) AS max FROM m_bihinkyotu WHERE daibun = :daibun AND chubun = :chubun
