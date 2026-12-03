-- 諸室の選べる部屋（現行 ShisetuYoyakuSyosai の Resources\f_syoshituyoyaku_readlist.sql。WHERE 施設コード・所属主室コード、並びは部屋コード）
-- 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）諸室」
SELECT
  FALSE AS yoyaku,
  m_heya.heyanm AS heyanm,
  m_heya.heyacd AS syohey,
  m_heya.kai AS kai,
  CASE WHEN m_heya.gaikbn = 0 THEN 2 ELSE 1 END AS gaisen,
  CASE WHEN m_heya.gaikbn = 1 THEN '使用可' ELSE '外線無' END AS gaisnm,
  m_heya.timkbn AS timkbn,
  m_heya.sisecd AS syosis,
  m_heya.syucd AS syucd,
  m_heya.heyakbn AS heyakbn
FROM m_heya
WHERE m_heya.syukbn = 1 AND m_heya.kaskbn = 0 AND m_heya.sisecd = :sisecd AND m_heya.syucd = :syucd
ORDER BY m_heya.heyacd
