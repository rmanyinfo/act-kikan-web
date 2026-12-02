-- 備品共通（現行 read_Master の中から、大・中・小分類が一致する最初の行）
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
SELECT * FROM m_bihinkyotu WHERE daibun = :daibun AND chubun = :chubun AND syobun = :syobun ORDER BY daibun, chubun, syobun LIMIT 1
