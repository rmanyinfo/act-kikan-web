-- f_nyukin_ReadNikkeiZaidan（入金日計表・財団分）。現行 Act.Kakutei.NyukinNikkeiCheck の SQL リソースをそのまま写したもの。2026-12-04 古屋さん依頼「お金：No.48 入金日計表チェック」
SELECT 
  CASE WHEN f_nyukin.kakflg = 0 THEN '確定前' 
       WHEN f_nyukin.kakflg = 1 THEN '処理中' 
	   WHEN f_nyukin.kakflg = 2 THEN '確定済' 
       ELSE '確定取消' END 状態,
  CASE WHEN f_yoyakukyotu.gyocd != 12 THEN 0 
       ELSE 1 END 顧客種別CD,
  CASE WHEN f_yoyakukyotu.gyocd != 12 THEN '一般のみ' 
       ELSE '財団のみ' END 顧客種別,
  Trim(to_char(f_nyukin.nnendo, '00')) || Trim(to_char(f_nyukin.nrenbn, '000000')) AS 入金番号,
  overlay(overlay(Trim(to_char(f_nyukin.nyuymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 入金日,
  CASE WHEN f_nyukin.syorib = 0 THEN ''
       ELSE overlay(overlay(Trim(to_char(f_nyukin.syorib, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) END 入金処理日,
  f_nyukin.nyuho AS 入金方法CD,
  CASE WHEN f_nyukin.nyuho = 0 THEN '現金' 
       WHEN f_nyukin.nyuho = 1 THEN '振込' 
       ELSE '他' END 入金方法,
  CASE WHEN f_nyukin.nyuho = 1 THEN f_nyukin.nyukoz END 入金先口座,
  CASE WHEN f_nyukin.nyuho = 1 THEN m_code_kouza.nihong END 口座,
  Trim(to_char(f_nyukin.snendo,'00')) || Trim(to_char(f_nyukin.srenbn, '00000')) || '-' || Trim(to_char(f_nyukin.seieda,'00')) AS 請求書番号,
  f_yoyakukyotu.kokcd AS 顧客コード,
  CASE WHEN f_seikyu.seikj != '' THEN f_seikyu.seikj 
       ELSE '*' || f_seikyu_rireki.seikj END 顧客名,
  overlay(overlay(Trim(to_char(f_yoyakukyotu.endymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 利用終了日,
  f_nyukin.gokkin - f_nyukin.azukin AS 施設使用料,
  f_nyukin.azukin AS 預り金,
  f_nyukin.gokkin AS 合計,
  CASE WHEN f_nyukin.nyuymd <= f_yoyakukyotu.endymd THEN f_nyukin.gokkin - f_nyukin.azukin
       ELSE 0 END 前受金,
  CASE WHEN f_nyukin.nyuymd <= f_yoyakukyotu.endymd THEN 0
       ELSE f_nyukin.gokkin - f_nyukin.azukin END 未収金,
  CASE WHEN f_nyukin.kakymd = 0 THEN ''
       ELSE overlay(overlay(Trim(to_char(f_nyukin.kakymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) END 入金確定日,
  f_nyukin.kakflg AS 確定処理フラグ,
  f_nyukin.nyukbn AS 入金区分,
  CASE WHEN f_nyukin.nyukoz = '1' THEN 1
       WHEN f_nyukin.nyukoz = '8' THEN 2
	   WHEN f_nyukin.nyukoz = '2' THEN 3
	   WHEN f_nyukin.nyukoz = '3' THEN 4
	   WHEN f_nyukin.nyukoz = '4' THEN 5
	   WHEN f_nyukin.nyukoz = '5' THEN 6
	   WHEN f_nyukin.nyukoz = '6' THEN 7
	   WHEN f_nyukin.nyukoz = '7' THEN 8
       ELSE f_nyukin.nyukoz END 入金先口座S,
  f_nyukin.sazukin AS サポートサービス料
FROM 
  f_nyukin
LEFT JOIN f_yoyakukyotu ON 
  f_nyukin.snendo = f_yoyakukyotu.ynendo AND
  f_nyukin.srenbn = f_yoyakukyotu.yrenbn
LEFT JOIN f_seikyu ON 
  f_nyukin.snendo = f_seikyu.snendo AND
  f_nyukin.srenbn = f_seikyu.srenbn AND 
  f_nyukin.seieda = f_seikyu.seieda 
LEFT JOIN f_seikyu_rireki ON 
  f_nyukin.snendo = f_seikyu_rireki.snendo AND
  f_nyukin.srenbn = f_seikyu_rireki.srenbn AND 
  f_nyukin.seieda = f_seikyu_rireki.seieda 
LEFT JOIN 
  (
    SELECT 
      *
    FROM m_code
    WHERE cdsyu = 'NYUKOZ'
  ) AS m_code_kouza ON
  f_nyukin.nyukoz = cast(m_code_kouza.cd as integer)