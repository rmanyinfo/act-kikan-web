-- 一覧表Excel（現行 bihinKyotuMstRead2。サポートサービスのとき）。大分類未選択は 89～90、中分類未選択は全部
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
SELECT a.nihong AS 所有種別, b.nihong AS 大分類, c.nihong AS 中分類, d.nihong AS 備品名称, kaskbn, e.nihong AS 備品区分,
  siyou1, siyou2, siyou3, siyou4, tekib1, tekib2, tekib3, tekib4, bihfki, f.nihong AS 提携企業名, tkifax,
  tsiyou1, tsiyou2, tsiyou3, tsiyou4, ttekib1, ttekib2, ttekib3, ttekib4, mousim, hensim, oline, mousimo, hensimo
FROM m_bihinkyotu
LEFT JOIN m_code AS a ON a.cdsyu = 'SYOSYB' AND a.cd = cast(syosyb AS character varying(10))
LEFT JOIN m_code AS b ON b.cdsyu = 'DAIBUN' AND b.cd = daibun
LEFT JOIN m_code AS c ON c.cdsyu = 'DAICHU' AND c.cd = (daibun || chubun)
LEFT JOIN m_code AS d ON d.cdsyu = 'BIHSYB' AND d.cd = (daibun || chubun || syobun)
LEFT JOIN m_code AS e ON e.cdsyu = 'BIHKBN' AND e.cd = cast(bihkbn AS character varying(10))
LEFT JOIN m_code AS f ON f.cdsyu = 'TKIGYO' AND f.cd = cast(tkigyo AS character varying(10))
WHERE daibun BETWEEN :dfrom AND :dto AND chubun LIKE :chubun
ORDER BY syosyb, daibun, chubun, syobun, kikacd, hsiscd, hheycd
