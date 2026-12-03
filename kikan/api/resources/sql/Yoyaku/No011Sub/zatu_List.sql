-- 雑収入の一覧（現行 Act.Yoyaku.ShisetuYoyakuSyosai の Resources\f_bihinyoyaku_Read_ZatuList.sql。@tekiymd は使用日、並びは現行の Sort）
-- 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）雑収入・設備備品」
SELECT 
  m_code.nihong AS zatunm,  
	CASE WHEN m_bihinkyotu.tekib2 <= :tekiymd THEN
		CASE WHEN m_bihinkyotu.tekib3 <= :tekiymd Then
			CASE WHEN m_bihinkyotu.tekib4 <= :tekiymd Then
				m_bihinkyotu.siyou4
			ELSE
				m_bihinkyotu.siyou3
			END
		ELSE
			m_bihinkyotu.siyou2
		END
	ELSE
		m_bihinkyotu.siyou1
	END AS tanka,
  m_bihinkyotu.syosyb,
  m_bihinkyotu.daibun,
  m_bihinkyotu.chubun,
  m_bihinkyotu.syobun,
  m_bihinkyotu.kikacd,
  m_bihinkyotu.hsiscd,
  m_bihinkyotu.hheycd,
  m_bihinkyotu.bihkbn
FROM 
  m_bihinkyotu
LEFT JOIN
  m_code ON 'BIHSYB' = m_code.cdsyu AND
            (m_bihinkyotu.daibun || m_bihinkyotu.chubun || m_bihinkyotu.syobun) = m_code.cd
WHERE
  daibun = '88' AND kaskbn = 0
ORDER BY daibun, chubun, syobun, kikacd, hsiscd, hheycd
