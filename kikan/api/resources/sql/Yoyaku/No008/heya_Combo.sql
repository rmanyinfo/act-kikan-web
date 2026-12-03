-- 部屋のコンボ（現行 m_code_HeyaComboInit。名前は使用日で heyanm〜heyanm4 を選ぶ）
-- 現行は並びの指定が無い。Web版は部屋コードの順にする
-- 2026-12-03 古屋さん依頼「No.8 施設予約 区切り4（登録・新規作成）」
SELECT
    m_heya.heyacd AS cd,
    CASE
        WHEN :siyoub >= m_heya.hntekib2 THEN
            CASE
                WHEN :siyoub >= m_heya.hntekib3 THEN
                    CASE WHEN :siyoub >= m_heya.hntekib4 THEN m_heya.heyanm4 ELSE m_heya.heyanm3 END
                ELSE m_heya.heyanm2
            END
        ELSE m_heya.heyanm
    END AS nm
FROM m_heya
WHERE ((m_heya.syukbn = 0) OR (m_heya.syukbn = 1 AND m_heya.heyakbn = 2))
  AND m_heya.kaskbn = 0
  AND m_heya.sisecd = :sisecd
ORDER BY m_heya.heyacd
