-- 規制情報の一覧。現行 read_Data（SELECT * FROM m_kisei ORDER BY msisecd,mheyacd）。
-- 名称は現行どおり施設マスタと「貸出の部屋」（kaskbn = '0'）から引く（なければ空）
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
SELECT k.msisecd, k.mheyacd, k.msiyouh, k.ksisecd, k.kheyacd, k.ksiyouh,
  COALESCE(ms.sisenm, '') AS msisenm, COALESCE(mh.heyanm, '') AS mheyanm,
  COALESCE(ks.sisenm, '') AS ksisenm, COALESCE(kh.heyanm, '') AS kheyanm
FROM m_kisei k
LEFT JOIN m_shisetu ms ON ms.sisecd = k.msisecd
LEFT JOIN m_heya mh ON mh.sisecd = k.msisecd AND mh.heyacd = k.mheyacd AND mh.kaskbn = 0
LEFT JOIN m_shisetu ks ON ks.sisecd = k.ksisecd
LEFT JOIN m_heya kh ON kh.sisecd = k.ksisecd AND kh.heyacd = k.kheyacd AND kh.kaskbn = 0
ORDER BY k.msisecd, k.mheyacd
