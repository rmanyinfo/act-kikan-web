-- 備品共通の削除（現行 bihinDelete）
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
DELETE FROM m_bihinkyotu WHERE syosyb = :syosyb AND daibun = :daibun AND chubun = :chubun AND syobun = :syobun AND kikacd = :kikacd AND hsiscd = :hsiscd AND hheycd = :hheycd
