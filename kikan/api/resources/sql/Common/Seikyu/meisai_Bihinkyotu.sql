-- 備品共通マスタ（現行 m_bihinkyotu_Read.sql）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り2b（請求書作成）」：請求明細の組み立てに使う
SELECT bihfki FROM m_bihinkyotu
 WHERE syosyb = :syosyb AND daibun = :daibun AND chubun = :chubun AND syobun = :syobun
   AND kikacd = :kikacd AND hsiscd = :hsiscd AND hheycd = :hheycd
