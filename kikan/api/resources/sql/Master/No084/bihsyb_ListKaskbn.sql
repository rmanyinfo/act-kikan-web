-- 一覧（現行 read_Data「提供可」kaskbn=0／「提供不可」kaskbn=1）
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
SELECT m_code.cd, m_code.nihong, m_code.eisukn FROM m_code
LEFT JOIN (SELECT DISTINCT daibun, chubun, syobun, kaskbn FROM m_bihinkyotu) AS b1 ON cd = b1.daibun || b1.chubun || b1.syobun
WHERE cdsyu = 'BIHSYB' AND cd BETWEEN :cdfrom AND :cdto AND kaskbn = :kaskbn
ORDER BY cd
