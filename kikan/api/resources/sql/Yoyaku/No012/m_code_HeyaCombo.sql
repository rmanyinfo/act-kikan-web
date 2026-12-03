-- 現行 Act.Yoyaku.YoyakuSyokai の Resources/m_code_HeyaCombo.sql のコピー（2026-12-03 古屋さん依頼「予約の残り No.12 予約照会」）
-- @名前 は No012YoyakuSyokaiRepository でバインド付きの条件に置き換える（現行は文字列で埋めていた）
SELECT 
  m_heya.heyacd AS 部屋コード,
    CASE
        WHEN @SIYOUBI >= m_heya.hntekib2 THEN
            CASE
                WHEN @SIYOUBI >= m_heya.hntekib3 THEN
                    CASE
                        WHEN @SIYOUBI >= m_heya.hntekib4
                            THEN m_heya.heyanm4
                        ELSE
                            m_heya.heyanm3
                    END
                ELSE
                    m_heya.heyanm2
            END
        ELSE
            m_heya.heyanm
   END AS 部屋名
FROM 
  m_heya 
WHERE
  m_heya.kaskbn = 0 AND m_heya.sisecd = @SHISETU
