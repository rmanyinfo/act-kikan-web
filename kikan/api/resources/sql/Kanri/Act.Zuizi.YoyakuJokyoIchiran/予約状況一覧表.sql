-- 現行テンプレート「予約状況一覧表.xlsx」の設定シート **CommandText をそのまま写した（**Sort：施設コード,使用日,受付日,予約枝番,部屋コード）。2026-12-04 古屋さん依頼「一覧：No.32 予約状況一覧表」
SELECT
 f_yoyakusyosai.sisecd as 施設コード,
 m_shisetu.sisenm as 施設名,
 overlay(overlay(Trim(to_char(f_yoyakukyotu.yoyakb, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) as 受付日,
 Trim(to_char(f_yoyakusyosai.ynendo,'00')) || Trim(to_char(f_yoyakusyosai.yrenbn, '00000')) AS 予約番号,
 overlay(overlay(Trim(to_char(f_yoyakusyosai.siyoub, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) as 使用日,
 f_yoyakusyosai.yoyeda as 予約枝番,
 f_yoyakusyosai.heyacd as 部屋コード,
 m_heya1.heyanm as 部屋名,
 overlay(Trim(to_char(f_yoyakusyosai.statim, '0000')) placing ':' from 3 for 0) as 開始時刻,
 overlay(Trim(to_char(f_yoyakusyosai.endtim, '0000')) placing ':' from 3 for 0) as 終了時刻,
 f_yoyakukyotu.moyonm as 催物名,
 f_yoyakukyotu.kokkj as 利用者名,
 f_yoyakukyotu.dankai as 段階コード,
 case when (f_yoyakusyosai.torflg <> 0) and (f_yoyakukyotu.dankai <> '7') then '枝番取消' else m_code1.nihong end as 予約段階,
 to_char(f_yoyakukyotu.ninzu, '999999') || ' 人' || ' (' || to_char(f_yoyakusyosai.ninzu1+f_yoyakusyosai.ninzu2, '999999fm') || ' 人)' as 利用人数,
 f_yoyakukyotu.renkj as 連絡者氏名,
 CASE f_yoyakukyotu.webflg WHEN 0 THEN '' ELSE Trim(to_char(f_yoyakukyotu.wentymd,'00000000')) || '-' || Trim(to_char(f_yoyakukyotu.wenthms, '000000')) END AS WEB申込番号,
 m_code2.nihong as 担当者名
FROM
 (f_yoyakusyosai
INNER JOIN m_shisetu
ON m_shisetu.sisecd = f_yoyakusyosai.sisecd
INNER JOIN f_yoyakukyotu
ON f_yoyakukyotu.ynendo = f_yoyakusyosai.ynendo
AND f_yoyakukyotu.yrenbn = f_yoyakusyosai.yrenbn
INNER JOIN
  f_yoyakuhenkorireki ON 
  f_yoyakuhenkorireki.ynendo = f_yoyakusyosai.ynendo AND 
  f_yoyakuhenkorireki.yrenbn = f_yoyakusyosai.yrenbn AND
  f_yoyakuhenkorireki.chgnm = '予約番号'OR
  f_yoyakuhenkorireki.chgnm = '催事事項'
INNER JOIN m_heya as m_heya1
ON  m_heya1.sisecd = f_yoyakusyosai.sisecd
AND m_heya1.heyacd = f_yoyakusyosai.heyacd
INNER JOIN m_code as m_code1
ON m_code1.cdsyu = 'DANKAI'
AND m_code1.cd = f_yoyakukyotu.dankai
INNER JOIN m_code as m_code2
ON m_code2.cdsyu = 'OPECD'
AND f_yoyakuhenkorireki.chgcd = to_number(m_code2.cd, '00000'))
UNION ALL
SELECT
 f_yoyakusyosai.sisecd as 施設コード,
 m_shisetu.sisenm as 施設名,
 overlay(overlay(Trim(to_char(f_yoyakukyotu.yoyakb, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) as 受付日,
 Trim(to_char(f_yoyakusyosai.ynendo,'00')) || Trim(to_char(f_yoyakusyosai.yrenbn, '00000')) AS 予約番号,
 overlay(overlay(Trim(to_char(f_yoyakusyosai.siyoub, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) as 使用日,
 f_yoyakusyosai.yoyeda as 予約枝番,
 f_syoshituyoyaku.syohey as 部屋コード,
 m_heya2.heyanm as 部屋名,
 overlay(Trim(to_char(f_syoshituyoyaku.statim, '0000')) placing ':' from 3 for 0) as 開始時刻,
 overlay(Trim(to_char(f_syoshituyoyaku.endtim, '0000')) placing ':' from 3 for 0) as 終了時刻,
 '' as 催物名,
 '' as 利用者名,
 f_yoyakukyotu.dankai as 段階コード,
 case when (f_yoyakusyosai.torflg <> 0) and (f_yoyakukyotu.dankai <> '7') then '枝番取消' else m_code1.nihong end as 予約段階,
  null as 利用人数,
 '' as 連絡者氏名,
 CASE f_yoyakukyotu.webflg WHEN 0 THEN '' ELSE Trim(to_char(f_yoyakukyotu.wentymd,'00000000')) || '-' || Trim(to_char(f_yoyakukyotu.wenthms, '000000')) END AS WEB申込番号,
 m_code2.nihong as 担当者名
FROM
 f_yoyakusyosai
INNER JOIN m_shisetu
ON m_shisetu.sisecd = f_yoyakusyosai.sisecd
INNER JOIN f_yoyakukyotu
ON f_yoyakukyotu.ynendo = f_yoyakusyosai.ynendo
AND f_yoyakukyotu.yrenbn = f_yoyakusyosai.yrenbn
INNER JOIN f_syoshituyoyaku
ON f_syoshituyoyaku.ynendo = f_yoyakusyosai.ynendo
AND f_syoshituyoyaku.yrenbn = f_yoyakusyosai.yrenbn
AND f_syoshituyoyaku.yoyeda = f_yoyakusyosai.yoyeda
INNER JOIN m_heya as m_heya2
ON  m_heya2.sisecd = f_syoshituyoyaku.syosis
AND m_heya2.heyacd = f_syoshituyoyaku.syohey
INNER JOIN m_code as m_code1
ON m_code1.cdsyu = 'DANKAI'
AND m_code1.cd = f_yoyakukyotu.dankai
INNER JOIN m_code as m_code2
ON m_code2.cdsyu = 'OPECD'
AND m_code2.cd = to_char(f_yoyakusyosai.yoyeda,'00000')
