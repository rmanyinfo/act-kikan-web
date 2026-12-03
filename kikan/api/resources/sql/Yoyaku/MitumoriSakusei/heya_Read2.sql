-- 部屋マスタ（現行 m_heyaDAO.ReadHeya2・m_heya_Read2.sql：使用日の部屋名）
-- 2026-12-03 古屋さん依頼「見積：No.8「見積作成」・No.16 見積のみ登録（予約の残り）」：見積データの作成（現行 SetMitumoriTable）
--   20261117 新部屋名が見積明細に反映されていない障害対応で現行に足されたもの
SELECT sisecd, heyacd,
    CASE
        WHEN :siyoub1 >= m_heya.hntekib2 THEN
            CASE
                WHEN :siyoub2 >= m_heya.hntekib3 THEN
                    CASE
                        WHEN :siyoub3 >= m_heya.hntekib4 THEN m_heya.heyanm4
                        ELSE m_heya.heyanm3
                    END
                ELSE m_heya.heyanm2
            END
        ELSE m_heya.heyanm
    END AS heyanm,
    reiryo1, tekib1, reiryo2, tekib2, reiryo3, tekib3, reiryo4, tekib4
  FROM m_heya
 WHERE sisecd = :sisecd
   AND heyacd = :heyacd
