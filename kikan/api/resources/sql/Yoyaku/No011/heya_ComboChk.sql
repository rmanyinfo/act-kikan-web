-- 部屋のコンボに無い部屋を足すとき（現行 m_code_HeyaComboChk：使用日に合わせた部屋名）
-- 2026-12-03 古屋さん依頼「施設予約（No.8）区切り2（予約詳細 No.11 の表示）」
SELECT m_heya.heyacd,
  CASE WHEN :ymd1 >= m_heya.hntekib2 THEN
         CASE WHEN :ymd2 >= m_heya.hntekib3 THEN
                CASE WHEN :ymd3 >= m_heya.hntekib4 THEN m_heya.heyanm4 ELSE m_heya.heyanm3 END
              ELSE m_heya.heyanm2 END
       ELSE m_heya.heyanm END AS heyanm
FROM m_heya
WHERE m_heya.kaskbn = 0 AND m_heya.sisecd = :sisecd AND m_heya.heyacd = :heyacd
ORDER BY m_heya.heyacd
