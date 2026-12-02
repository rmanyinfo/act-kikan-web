-- 一覧表Excel（現行 bihinKyotuMstRead2。備品名称を入れたとき）。貸出／管理と現行単価では絞らない（現行どおり）
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
SELECT a.nihong AS 所有種別, b.nihong AS 大分類, c.nihong AS 中分類, d.nihong AS 備品名称, e.sisenm AS 保管施設, f.heyanm AS 保管部屋, g.sisenm AS 使用施設, h.nihong AS 備品区分, m_bihinkyotu.*
FROM m_bihinkyotu
LEFT JOIN m_code AS a ON a.cdsyu = 'SYOSYB' AND a.cd = cast(syosyb AS character varying(10))
LEFT JOIN m_code AS b ON b.cdsyu = 'DAIBUN' AND b.cd = daibun
LEFT JOIN m_code AS c ON c.cdsyu = 'DAICHU' AND c.cd = (daibun || chubun)
LEFT JOIN m_code AS d ON d.cdsyu = 'BIHSYB' AND d.cd = (daibun || chubun || syobun)
LEFT JOIN m_shisetu AS e ON e.sisecd = hsiscd
LEFT JOIN m_heya AS f ON f.sisecd = hsiscd AND f.heyacd = hheycd
LEFT JOIN m_shisetu AS g ON g.sisecd = ssicd1
LEFT JOIN m_code AS h ON h.cdsyu = 'BIHKBN' AND h.cd = cast(bihkbn AS character varying(10))
INNER JOIN m_code ON (m_bihinkyotu.daibun || m_bihinkyotu.chubun || m_bihinkyotu.syobun) = m_code.cd
WHERE (NOT (m_bihinkyotu.daibun = '88' OR m_bihinkyotu.daibun = '89' OR m_bihinkyotu.daibun = '90'))
  AND (:ssicd1 = '' OR m_bihinkyotu.ssicd1 = :ssicd1b)
  AND (:bihkbn < 0 OR m_bihinkyotu.bihkbn = :bihkbnb)
  AND (:nihong = '' OR m_code.nihong LIKE :nihonglike)
  AND (:code = '' OR (m_bihinkyotu.daibun = :cdai AND m_bihinkyotu.chubun = :cchu AND m_bihinkyotu.syobun = :csyo))
ORDER BY m_bihinkyotu.syosyb, m_bihinkyotu.daibun, m_bihinkyotu.chubun, m_bihinkyotu.syobun, m_bihinkyotu.kikacd, m_bihinkyotu.hsiscd, m_bihinkyotu.hheycd
