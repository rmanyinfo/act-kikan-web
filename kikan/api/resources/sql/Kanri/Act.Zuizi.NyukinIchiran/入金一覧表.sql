-- 現行テンプレート「入金一覧表.xlsx」の設定シート **CommandText をそのまま写した。2026-12-04 古屋さん依頼「お金：No.27・28・45～52 一覧」
SELECT 
  overlay(overlay(Trim(to_char(f_nyukin.syorib, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 入金処理日,
  Trim(to_char(f_nyukin.snendo,'00')) || Trim(to_char(f_nyukin.srenbn, '00000')) || '-' || Trim(to_char(f_nyukin.seieda,'00')) AS "請求番号",
  overlay(overlay(Trim(to_char(f_yoyakukyotu.endymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 利用終了日,
  f_yoyakukyotu.moyonm AS 催物名,
  f_yoyakukyotu.addr2 || f_yoyakukyotu.addr3 || f_yoyakukyotu.addr4 AS 主催者住所,
  f_yoyakukyotu.kokkj AS 主催者氏名,
  f_yoyakukyotu.daikj AS 代表者氏名,
  overlay(overlay(Trim(to_char(f_seikyu.seikyb, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 請求日,
  overlay(overlay(Trim(to_char(f_seikyu.nouki, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 納期,
  f_seikyu.gokeis AS 合計請求額,
  Trim(to_char(f_nyukin.nnendo,'00')) || '-' || Trim(to_char(f_nyukin.nrenbn, '000000')) AS 入金番号,
  CASE WHEN f_nyukin.ryono = 0 THEN ''
       ELSE Trim(to_char(f_nyukin.ryono,'00000000')) END 領収番号,
  CASE WHEN f_nyukin.nyuho = 0 THEN '現金' 
       WHEN f_nyukin.nyuho = 1 THEN '振込' 
       ELSE '他' END 入金方法名称,
  overlay(overlay(Trim(to_char(f_nyukin.nyuymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 入金日,
  f_nyukin.gokkin AS 入金金額,
  f_nyukin.zandak AS 金額残高,
  f_nyukin.gokkin - f_nyukin.takin AS 施設入金額,
  f_nyukin.takin AS その他入金額,
CASE WHEN f_nyukin.torkbn = 0 THEN '' ELSE m_code.nihong END AS 取消理由
FROM 
  f_nyukin
LEFT JOIN f_seikyu ON 
  f_nyukin.snendo = f_seikyu.snendo AND
  f_nyukin.srenbn = f_seikyu.srenbn AND
  f_nyukin.seieda = f_seikyu.seieda
LEFT JOIN f_yoyakukyotu ON 
  f_nyukin.snendo = f_yoyakukyotu.ynendo AND
  f_nyukin.srenbn = f_yoyakukyotu.yrenbn
LEFT JOIN m_code ON 
  m_code.cdsyu = 'TORIYU' AND
  f_nyukin.torkbn = to_number(m_code.cd ,'0')
WHERE
(  (f_nyukin.seikbn != 1 AND f_yoyakukyotu.moyonm != '預り金') OR
  (f_nyukin.nyukbn != 1 AND f_yoyakukyotu.moyonm = '預り金'))
