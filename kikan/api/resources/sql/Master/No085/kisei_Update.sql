-- 規制情報の更新（選んだ行を書き換える）。現行 update_Data
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
UPDATE m_kisei SET msisecd = :msisecd, mheyacd = :mheyacd, msiyouh = :msiyouh, ksisecd = :ksisecd, kheyacd = :kheyacd, ksiyouh = :ksiyouh
WHERE msisecd = :o_msisecd AND mheyacd = :o_mheyacd AND msiyouh = :o_msiyouh AND ksisecd = :o_ksisecd AND kheyacd = :o_kheyacd AND ksiyouh = :o_ksiyouh
