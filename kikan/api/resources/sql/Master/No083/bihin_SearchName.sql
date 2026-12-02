-- 検索（現行 bihinKyotuMstRead。備品名称を入れたとき：m_code を cd だけで結ぶのも現行どおり）
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
SELECT m_bihinkyotu.*, h.heyanm FROM m_bihinkyotu
INNER JOIN m_code ON (m_bihinkyotu.daibun || m_bihinkyotu.chubun || m_bihinkyotu.syobun) = m_code.cd
LEFT JOIN m_heya AS h ON h.sisecd = m_bihinkyotu.hsiscd AND h.heyacd = m_bihinkyotu.hheycd
WHERE (NOT (m_bihinkyotu.daibun = '88' OR m_bihinkyotu.daibun = '89' OR m_bihinkyotu.daibun = '90'))
  AND (:ssicd1 = '' OR m_bihinkyotu.ssicd1 = :ssicd1b)
  AND (:bihkbn < 0 OR m_bihinkyotu.bihkbn = :bihkbnb)
  AND (:nihong = '' OR m_code.nihong LIKE :nihonglike)
  AND (:code = '' OR (m_bihinkyotu.daibun = :cdai AND m_bihinkyotu.chubun = :cchu AND m_bihinkyotu.syobun = :csyo))
  AND (:kaskbn < 0 OR m_bihinkyotu.kaskbn = :kaskbnb)
ORDER BY m_bihinkyotu.syosyb, m_bihinkyotu.daibun, m_bihinkyotu.chubun, m_bihinkyotu.syobun, m_bihinkyotu.kikacd, m_bihinkyotu.hsiscd, m_bihinkyotu.hheycd
