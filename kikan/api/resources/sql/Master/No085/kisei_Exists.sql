-- 同じ規制があるか（現行 insert_Check：一覧に同じ行があれば登録しない）
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
SELECT 1 FROM m_kisei WHERE msisecd = :msisecd AND mheyacd = :mheyacd AND msiyouh = :msiyouh AND ksisecd = :ksisecd AND kheyacd = :kheyacd AND ksiyouh = :ksiyouh
