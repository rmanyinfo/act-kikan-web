-- 現行テンプレート「20200907まで未入金一覧表.xlsx」の設定シート **CommandText をそのまま写した。2026-12-04 古屋さん依頼「お金：No.27・28・45～52 一覧」
SELECT 
  Trim(to_char(f_seikyu.snendo, '00')) || Trim(to_char(f_seikyu.srenbn,'00000')) ||
  '-' || Trim(to_char(f_seikyu.seieda,'00')) as 請求番号,
  f_yoyakukyotu.kokcd as 顧客コード,
  f_yoyakukyotu.kokkj as 請求者名,
  f_yoyakukyotu.rentel as 連絡者電話番号,
  f_yoyakukyotu.renkj as 連絡者氏名,
  f_yoyakukyotu.rensyo as 連絡者所属,
  m_shisetu.sisenm as 使用施設,
  overlay(overlay(Trim(to_char(f_yoyakukyotu.staymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0)   as 使用開始日,
  overlay(overlay(Trim(to_char(f_yoyakukyotu.endymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0)   as 使用終了日,
  CASE WHEN f_seikyu.seisyu = '3' THEN '３割' 
       WHEN f_seikyu.seisyu = '7' THEN '７割' 
       WHEN f_seikyu.seisyu = 'Z' THEN '全額' 
       WHEN f_seikyu.seisyu = 'C' THEN '市負担' 
       ELSE '精算' END 請求種類名称,
  overlay(overlay(Trim(to_char(f_seikyu.seikyb, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0)  as 請求日,
  overlay(overlay(Trim(to_char(f_seikyu.nouki, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0)   as 納期,
  f_seikyu.gokeis as 請求金額,
  f_seikyu.gokein as 入金済額,
  f_seikyu.gokeis - f_seikyu.gokein as 未入金額,
  m_code.nihong as 担当者
FROM 
  f_seikyu
LEFT JOIN f_yoyakukyotu ON 
  f_seikyu.snendo = f_yoyakukyotu.ynendo AND
  f_seikyu.srenbn = f_yoyakukyotu.yrenbn 
LEFT JOIN m_shisetu ON 
  f_yoyakukyotu.sisecd1 = m_shisetu.sisecd
LEFT JOIN m_code ON 
  Trim(to_char(f_yoyakukyotu.tantcd1, '00000')) = m_code.cd
WHERE
  f_seikyu.seikbn != 1
AND
  f_seikyu.nyusta != 3
