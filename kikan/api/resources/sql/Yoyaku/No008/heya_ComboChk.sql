-- コンボに無い部屋コードを入れたとき（現行 m_code_HeyaComboChk：一覧の条件に合わない部屋も、貸出区分 0 なら選べる）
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
WHERE m_heya.kaskbn = 0 AND m_heya.sisecd = :sisecd AND m_heya.heyacd = :heyacd
