-- 備品共通の削除（現行 delete_Bihnkyotu）
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
DELETE FROM m_bihinkyotu WHERE daibun = :daibun AND chubun = :chubun AND syobun = :syobun
