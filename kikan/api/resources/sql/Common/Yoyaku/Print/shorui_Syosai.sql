-- 帳票（申込書・確認書・変更確認書・仮予約確認書・事業計画書）の明細（現行 f_yoyakusyosai_Read に kyaflg = 0・torflg = 0 を足し、処理日付・施設コード・部屋コードで並べる）
--   帳票で使う列だけにした。並びの同じ行は枝番の順にした（現行は決まっていない）
-- 2026-12-03 古屋さん依頼「No.8・No.11 区切り6（帳票）」
SELECT
  f_yoyakusyosai.yoyeda AS 処理枝番,
  f_yoyakusyosai.sisecd AS 施設コード,
  m_shisetu.sisenm AS 使用施設,
  f_yoyakusyosai.heyacd AS 部屋コード,
  CASE
    WHEN f_yoyakusyosai.siyoub >= m_heya.hntekib2 THEN
        CASE
            WHEN f_yoyakusyosai.siyoub >= m_heya.hntekib3 THEN
                CASE
                    WHEN f_yoyakusyosai.siyoub >= m_heya.hntekib4
                        THEN m_heya.heyanm4
                    ELSE
                        m_heya.heyanm3
                END
            ELSE
                m_heya.heyanm2
        END
    ELSE
        m_heya.heyanm
END AS 使用部屋,
  f_yoyakusyosai.siyoub AS 処理日付,
  f_yoyakusyosai.statim AS 開始時刻,
  f_yoyakusyosai.endtim AS 終了時刻
FROM
  f_yoyakusyosai
LEFT JOIN
  m_shisetu ON
  f_yoyakusyosai.sisecd = m_shisetu.sisecd
LEFT JOIN
  m_heya ON
  f_yoyakusyosai.sisecd = m_heya.sisecd AND
  f_yoyakusyosai.heyacd = m_heya.heyacd
WHERE f_yoyakusyosai.ynendo = :yn AND f_yoyakusyosai.yrenbn = :yr AND f_yoyakusyosai.kyaflg = 0 AND f_yoyakusyosai.torflg = 0
ORDER BY 処理日付, 施設コード, 部屋コード, 処理枝番
