-- 規制情報の登録。現行 insert_Data
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
INSERT INTO m_kisei (msisecd, mheyacd, msiyouh, ksisecd, kheyacd, ksiyouh) VALUES (:msisecd, :mheyacd, :msiyouh, :ksisecd, :kheyacd, :ksiyouh)
