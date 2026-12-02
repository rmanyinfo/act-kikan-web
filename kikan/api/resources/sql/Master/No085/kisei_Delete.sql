-- 規制情報の削除。現行 delete_Data
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
DELETE FROM m_kisei WHERE msisecd = :msisecd AND mheyacd = :mheyacd AND msiyouh = :msiyouh AND ksisecd = :ksisecd AND kheyacd = :kheyacd AND ksiyouh = :ksiyouh
