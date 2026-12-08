-- 台帳メモ照会の一覧（現行 MemoSyokai の f_memo_Read.sql そのまま。並びは呼ぶ側で外に付ける）
-- 2026-12-03 古屋さん依頼「予約の残り No.6・7 台帳メモ」
SELECT
  trim(to_char(f_memo.taiymd, '0000/00/00'))  AS 対象日, 
  f_memo.tkbn AS 時間帯, 
  f_memo.sisecd AS 施設, 
  m_shisetu.sisenm AS 施設名,
  f_memo.heyacd AS 部屋, 
    CASE
        WHEN f_memo.taiymd >= m_heya.hntekib2 THEN
            CASE
                WHEN f_memo.taiymd >= m_heya.hntekib3 THEN
                    CASE
                        WHEN f_memo.taiymd >= m_heya.hntekib4
                            THEN m_heya.heyanm4
                        ELSE
                            m_heya.heyanm3
                    END
                ELSE
                    m_heya.heyanm2
            END
        ELSE
            m_heya.heyanm
    END AS 部屋名,
  f_memo.inpcd1 AS 入力者CD1, 
  m1.nihong AS 登録者1,
  f_memo.memosyu1 AS 種別CD1, 
  s1.nihong AS 種別1, 
  f_memo.tantcd1 AS 担当者CD1, 
  m2.nihong AS 担当者1,
  f_memo.memo1 AS メモ1,
  f_memo.inpcd2 AS 入力者CD2, 
  m3.nihong AS 登録者2,
  f_memo.memosyu2 AS 種別CD2, 
  s2.nihong AS 種別2, 
  f_memo.tantcd2 AS 担当者CD2, 
  m4.nihong AS 担当者2,
  f_memo.memo2 AS メモ2,
  f_memo.inpcd3 AS 入力者CD3, 
  m5.nihong AS 登録者3,
  f_memo.memosyu3 AS 種別CD3, 
  s3.nihong AS 種別3, 
  f_memo.tantcd3 AS 担当者CD3, 
  m6.nihong AS 担当者3,
  f_memo.memo3 AS メモ3,
  f_memo.inptim AS 入力日時,
  f_memo.inpcd AS 入力担当CD, 
  m7.nihong AS 入力担当, 
  f_memo.updtim AS 更新日時,
  f_memo.updcd AS 更新担当CD,
  m8.nihong AS 更新担当
FROM
  f_memo
LEFT JOIN
  m_shisetu ON f_memo.sisecd = m_shisetu.sisecd
LEFT JOIN
  m_heya ON f_memo.sisecd = m_heya.sisecd AND f_memo.heyacd = m_heya.heyacd
LEFT JOIN
  m_code as m1 ON m1.cdsyu = 'OPECD' AND m1.cd = f_memo.inpcd1 
LEFT JOIN
  m_code as m2 ON m2.cdsyu = 'OPECD' AND m2.cd = f_memo.tantcd1 
LEFT JOIN
  m_code as m3 ON m3.cdsyu = 'OPECD' AND m3.cd = f_memo.inpcd2 
LEFT JOIN
  m_code as m4 ON m4.cdsyu = 'OPECD' AND m4.cd = f_memo.tantcd2 
LEFT JOIN
  m_code as m5 ON m5.cdsyu = 'OPECD' AND m5.cd = f_memo.inpcd3 
LEFT JOIN
  m_code as m6 ON m6.cdsyu = 'OPECD' AND m6.cd = f_memo.tantcd3 
LEFT JOIN
  m_code as m7 ON m7.cdsyu = 'OPECD' AND m7.cd = f_memo.inpcd 
LEFT JOIN
  m_code as m8 ON m8.cdsyu = 'OPECD' AND m8.cd = f_memo.updcd 
LEFT JOIN
  m_code as s1 ON s1.cdsyu = 'MEMO' AND s1.cd = f_memo.memosyu1 
LEFT JOIN
  m_code as s2 ON s2.cdsyu = 'MEMO' AND s2.cd = f_memo.memosyu2 
LEFT JOIN
  m_code as s3 ON s3.cdsyu = 'MEMO' AND s3.cd = f_memo.memosyu3 
