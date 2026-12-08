-- 現行 Act.DBAccess の Resources\m_bihinkyotuSQL\m_bihinkyotu_Read.sql をそのまま写したもの（@名前 → :名前）
-- 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）雑収入・設備備品」
SELECT *
  FROM m_bihinkyotu
 WHERE syosyb = :syosyb
   AND daibun = :daibun
   AND chubun = :chubun
   AND syobun = :syobun
   AND kikacd = :kikacd
   AND hsiscd = :hsiscd
   AND hheycd = :hheycd
