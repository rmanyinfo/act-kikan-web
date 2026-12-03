-- 現行 Act.Yoyaku.YoyakuSyokai の Resources/f_yoyaku_CountYDN.sql のコピー（2026-12-03 古屋さん依頼「予約の残り No.12 予約照会」）
-- @名前 は No012YoyakuSyokaiRepository でバインド付きの条件に置き換える（現行は文字列で埋めていた）
(SELECT
    *
FROM
    (SELECT trim(to_char(f_yoyakukyotu.ynendo, '00'))||trim(to_char(f_yoyakukyotu.yrenbn, '00000')) AS row 
FROM 
  f_yoyakukyotu
LEFT JOIN
  f_yoyakusyosai ON 
  f_yoyakukyotu.ynendo = f_yoyakusyosai.ynendo AND 
  f_yoyakukyotu.yrenbn = f_yoyakusyosai.yrenbn 
LEFT JOIN
  m_shisetu ON
  f_yoyakusyosai.sisecd = m_shisetu.sisecd 
LEFT JOIN
  m_heya ON
  f_yoyakusyosai.sisecd = m_heya.sisecd AND
  f_yoyakusyosai.heyacd = m_heya.heyacd
LEFT JOIN
  m_code as tanto1 ON
  f_yoyakukyotu.tantcd1 = to_number(tanto1.cd,'00000') AND
  tanto1.cdsyu = 'OPECD'
LEFT JOIN
  m_code as tanto2 ON
  f_yoyakukyotu.tantcd2= to_number(tanto2.cd, '00000')  AND
  tanto2.cdsyu = 'OPECD'
LEFT JOIN
  m_code as moku ON
  f_yoyakukyotu.mokucd = to_number(moku.cd, '00') AND
  moku.cdsyu = 'MOKUCD'

WHERE
  1 = 1 AND f_yoyakukyotu.dankai <> '7' and f_yoyakusyosai.torflg = 0 
  @KOKCD
  @KOKNM
  @TELNM
  @RENNM
  @SAIJI
  @USEDAY
  @ENDDAY
  @KYSYMD
  @WARIFLG
  @WEBFLG
  @USENFLG
  @TEKIFLG
  @TANTO
  @SHISETU
  @HEYA
  @MOKUTEKI 
  @NAIYO 
  @USEN 
  @GENMEN 
  @CAN 
  @NET 
  @KKG 
  @TOKKIJK 
group by row) as x1
)
UNION ALL
(SELECT
    *
FROM
    (SELECT trim(to_char(f_yoyakukyotu.ynendo, '00'))||trim(to_char(f_yoyakukyotu.yrenbn, '00000')) AS row 
FROM 
  f_yoyakukyotu
LEFT JOIN
  f_yoyakusyosai ON 
  f_yoyakukyotu.ynendo = f_yoyakusyosai.ynendo AND 
  f_yoyakukyotu.yrenbn = f_yoyakusyosai.yrenbn 
LEFT JOIN
  m_shisetu ON
  f_yoyakusyosai.sisecd = m_shisetu.sisecd 
LEFT JOIN
  m_heya ON
  f_yoyakusyosai.sisecd = m_heya.sisecd AND
  f_yoyakusyosai.heyacd = m_heya.heyacd
LEFT JOIN
  m_code as tanto1 ON
  f_yoyakukyotu.tantcd1 = to_number(tanto1.cd,'00000') AND
  tanto1.cdsyu = 'OPECD'
LEFT JOIN
  m_code as tanto2 ON
  f_yoyakukyotu.tantcd2= to_number(tanto2.cd, '00000')  AND
  tanto2.cdsyu = 'OPECD'
LEFT JOIN
  m_code as moku ON
  f_yoyakukyotu.mokucd = to_number(moku.cd, '00') AND
  moku.cdsyu = 'MOKUCD'

WHERE
  1 = 1 AND (f_yoyakukyotu.dankai = '7' or (f_yoyakukyotu.dankai <> '7' and f_yoyakusyosai.torflg = 2 ))
  @KOKCD
  @KOKNM
  @TELNM
  @RENNM
  @SAIJI
  @USEDAY
  @ENDDAY
  @KYSYMD
  @WARIFLG
  @WEBFLG
  @USENFLG
  @TEKIFLG
  @TANTO
  @SHISETU
  @HEYA
  @MOKUTEKI 
  @NAIYO 
  @USEN 
  @GENMEN 
  @CAN 
  @NET 
  @KKG 
  @TOKKIJK 
group by row) as x2
WHERE
    NOT EXISTS (SELECT
                    *
                FROM
                    (SELECT trim(to_char(f_yoyakukyotu.ynendo, '00'))||trim(to_char(f_yoyakukyotu.yrenbn, '00000')) AS row 
FROM 
  f_yoyakukyotu
LEFT JOIN
  f_yoyakusyosai ON 
  f_yoyakukyotu.ynendo = f_yoyakusyosai.ynendo AND 
  f_yoyakukyotu.yrenbn = f_yoyakusyosai.yrenbn 
LEFT JOIN
  m_shisetu ON
  f_yoyakusyosai.sisecd = m_shisetu.sisecd 
LEFT JOIN
  m_heya ON
  f_yoyakusyosai.sisecd = m_heya.sisecd AND
  f_yoyakusyosai.heyacd = m_heya.heyacd
LEFT JOIN
  m_code as tanto1 ON
  f_yoyakukyotu.tantcd1 = to_number(tanto1.cd,'00000') AND
  tanto1.cdsyu = 'OPECD'
LEFT JOIN
  m_code as tanto2 ON
  f_yoyakukyotu.tantcd2= to_number(tanto2.cd, '00000')  AND
  tanto2.cdsyu = 'OPECD'
LEFT JOIN
  m_code as moku ON
  f_yoyakukyotu.mokucd = to_number(moku.cd, '00') AND
  moku.cdsyu = 'MOKUCD'

WHERE
  1 = 1 AND f_yoyakukyotu.dankai <> '7' and f_yoyakusyosai.torflg = 0 
  @KOKCD
  @KOKNM
  @TELNM
  @RENNM
  @SAIJI
  @USEDAY
  @ENDDAY
  @KYSYMD
  @WARIFLG
  @WEBFLG
  @USENFLG
  @TEKIFLG
  @TANTO
  @SHISETU
  @HEYA
  @MOKUTEKI 
  @NAIYO 
  @USEN 
  @GENMEN 
  @CAN 
  @NET 
  @KKG 
  @TOKKIJK 
group by row) as x3
                WHERE
                    x3.row = x2.row
                )
) ORDER BY row
