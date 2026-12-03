-- 設備備品の一覧（現行 Act.Yoyaku.ShisetuYoyakuSyosai の Resources\f_bihinyoyaku_ReadList.sql と ReadBihinList の条件・並び）
-- ・:tekiymd は使用日（単価の適用日）。現行の条件「備品KBN <> '7'」（サポートサービスを出さない）と並び「大分類,中分類,小分類,規格,保管施設コード,保管部屋コード」
-- ・現行は備品の予約状況（f_bihinyoyakujyokyo）を LEFT JOIN しているが、列には使っていないので結合しない（キーが一意なので行も変わらない）
-- 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）設備備品」
SELECT
  m_code2.nihong AS syoyu,
  m_shisetu.sisenm AS basho,
  m_code3.nihong AS bihkbnnm,
  m_code.nihong AS bihinm,
  m_heya.heyanm AS hheyanm,
  m_bihinkyotu.kikanm,
  CASE WHEN m_bihinkyotu.tekib2 <= :tekiymd THEN
    CASE WHEN m_bihinkyotu.tekib3 <= :tekiymd THEN
      CASE WHEN m_bihinkyotu.tekib4 <= :tekiymd THEN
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
  m_bihinkyotu.zaiko,
  m_bihinkyotu.syosyb,
  m_bihinkyotu.daibun,
  m_bihinkyotu.chubun,
  m_bihinkyotu.syobun,
  m_bihinkyotu.kikacd,
  m_bihinkyotu.ssicd1,
  m_bihinkyotu.hsiscd,
  m_bihinkyotu.hheycd,
  m_bihinkyotu.bihkbn
FROM
  m_bihinkyotu
LEFT JOIN
  m_code ON 'BIHSYB' = m_code.cdsyu AND (m_bihinkyotu.daibun || m_bihinkyotu.chubun || m_bihinkyotu.syobun) = m_code.cd
LEFT JOIN
  m_code AS m_code2 ON 'SYOSYB' = m_code2.cdsyu AND m_bihinkyotu.syosyb = cast(m_code2.cd as integer)
LEFT JOIN
  m_code AS m_code3 ON 'BIHKBN' = m_code3.cdsyu AND m_bihinkyotu.bihkbn = cast(m_code3.cd as integer)
LEFT JOIN
  m_shisetu ON m_bihinkyotu.ssicd1 = m_shisetu.sisecd
LEFT JOIN
  m_heya ON m_bihinkyotu.hsiscd = m_heya.sisecd AND
            m_bihinkyotu.hheycd = m_heya.heyacd
WHERE
  m_bihinkyotu.daibun <> '88' AND m_bihinkyotu.kaskbn = 0 AND m_bihinkyotu.bihkbn <> 7
ORDER BY m_bihinkyotu.daibun, m_bihinkyotu.chubun, m_bihinkyotu.syobun, m_bihinkyotu.kikacd, m_bihinkyotu.hsiscd, m_bihinkyotu.hheycd
