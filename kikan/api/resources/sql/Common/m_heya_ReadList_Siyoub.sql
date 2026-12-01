-- 部屋マスタ（m_heya）を読み、使用日に合わせた部屋名・時間帯区分を付ける
-- 部屋名：現行 Act.Yoyaku.ShisetuYoyaku の m_code_HeyaComboInit.sql と同じ CASE 式（20260722 部屋名変更）
--   使用日 >= hntekib2 なら heyanm2、>= hntekib3 なら heyanm3、>= hntekib4 なら heyanm4、それより前は heyanm
-- 時間帯区分：現行 Act.Yoyaku.SubModule の ModuleJikantaiHenkan.vb と同じ判定（20260126 使用時間変更）
--   使用日 >= btekib2 なら timkbn2、>= btekib3 なら timkbn3、>= btekib4 なら timkbn4、それより前は timkbn
-- ※ hntekib1 / btekib1 は現行の判定では使われていない（部屋マスタメンテで入力するだけ）
-- 2026-12-01 古屋さん依頼（共通部品①：コード・施設・部屋マスタの読込）
SELECT
    m_heya.*,
    CASE
        WHEN :ymd1 >= m_heya.hntekib2 THEN
            CASE
                WHEN :ymd2 >= m_heya.hntekib3 THEN
                    CASE
                        WHEN :ymd3 >= m_heya.hntekib4
                            THEN m_heya.heyanm4
                        ELSE
                            m_heya.heyanm3
                    END
                ELSE
                    m_heya.heyanm2
            END
        ELSE
            m_heya.heyanm
    END AS heyanm_siyoub,
    CASE
        WHEN :ymd4 >= m_heya.btekib2 THEN
            CASE
                WHEN :ymd5 >= m_heya.btekib3 THEN
                    CASE
                        WHEN :ymd6 >= m_heya.btekib4
                            THEN m_heya.timkbn4
                        ELSE
                            m_heya.timkbn3
                    END
                ELSE
                    m_heya.timkbn2
            END
        ELSE
            m_heya.timkbn
    END AS timkbn_siyoub
FROM
    m_heya
WHERE
    (:sisecd1 = '' OR m_heya.sisecd = :sisecd2)
ORDER BY
    m_heya.sisecd,
    m_heya.heyacd
