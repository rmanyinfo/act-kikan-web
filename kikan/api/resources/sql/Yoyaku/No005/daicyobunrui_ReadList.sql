-- 台帳分類マスタ一覧（現行 m_daicyobunrui_ReadList.sql。部屋名は使う日で部屋名1〜4を切り替える）
-- 現行は @SIYOUB を文字で置き換えていたが、Web版はバインドで渡す
-- 2026-12-04 古屋さん依頼「台帳も作って」（No.5 予約台帳 区切り1）
SELECT
	m_daicyobunrui.cyobuncd,
	m_daicyobunrui.cyobunnm,
	m_daicyobunrui.sisegpcd,
	m_daicyobunrui.sisegpnm,
	m_daicyobunrui.sisecd,
	m_shisetu.sisenm as sisenm,
	m_daicyobunrui.heyacd,
	    CASE
        WHEN CAST(:siyoub1 AS integer) >= m_heya.hntekib2 THEN
            CASE
                WHEN CAST(:siyoub2 AS integer) >= m_heya.hntekib3 THEN
                    CASE
                        WHEN CAST(:siyoub3 AS integer) >= m_heya.hntekib4
                            THEN m_heya.heyanm4
                        ELSE
                            m_heya.heyanm3
                    END
                ELSE
                    m_heya.heyanm2
            END
        ELSE
            m_heya.heyanm
    END as heyanm
FROM
	m_daicyobunrui
LEFT JOIN
	m_shisetu
ON
	m_daicyobunrui.sisecd = m_shisetu.sisecd
LEFT JOIN
	m_heya
ON
	m_daicyobunrui.sisecd = m_heya.sisecd and m_daicyobunrui.heyacd = m_heya.heyacd
ORDER BY
	cyobuncd,
	sisegpcd,
	sisecd,
	heyacd
