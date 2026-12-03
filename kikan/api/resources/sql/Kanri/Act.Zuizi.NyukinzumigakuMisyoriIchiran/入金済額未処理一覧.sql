-- 現行テンプレート「入金済額未処理一覧.xlsx」の設定シート **CommandText をそのまま写した。2026-12-04 古屋さん依頼「お金：No.27・28・45～52 一覧」
SELECT 
 Trim(to_char(f_yoyakukyotu.ynendo,'00')) || Trim(to_char(f_yoyakukyotu.yrenbn, '00000')) AS "予約番号",
 f_yoyakukyotu.kokkj AS "顧客名称",
 m_shisetu.sisenm as 使用施設,
 overlay(overlay(Trim(to_char(f_yoyakukyotu.staymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0)   as 使用開始日,
 overlay(overlay(Trim(to_char(f_yoyakukyotu.endymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0)   as 使用終了日,
 f_yoyakukyotu.nyukin AS "入金済額",
COALESCE(s1.ggokei,0) AS "還付請求額",
 a.nihong AS "予約段階",
 m_code.nihong as 担当者
FROM 
    f_yoyakukyotu
LEFT JOIN f_yoyakusyosai ON 
  f_yoyakusyosai.ynendo = f_yoyakukyotu.ynendo AND f_yoyakusyosai.yrenbn = f_yoyakukyotu.yrenbn AND f_yoyakusyosai.yoyeda = 1
LEFT JOIN m_shisetu ON 
  f_yoyakusyosai.sisecd = m_shisetu.sisecd
LEFT JOIN m_code ON 
  Trim(to_char(f_yoyakukyotu.tantcd1, '00000')) = m_code.cd
LEFT JOIN m_code as a ON  
  f_yoyakukyotu.dankai = a.cd AND a.cdsyu = 'DANKAI'
LEFT JOIN 
( SELECT snendo,srenbn,sum(gokeis) as ggokei 
   FROM f_seikyu 
   WHERE seikbn = 1 
   GROUP BY snendo,srenbn ) as s1 on 
  s1.snendo = f_yoyakukyotu.ynendo AND s1.srenbn = f_yoyakukyotu.yrenbn
WHERE
 ( f_yoyakukyotu.nyukin > 0) AND
 (f_yoyakukyotu.gokeir = 0 ) AND 
 (f_yoyakukyotu.dankai = '7' or f_yoyakukyotu.dankai = '4' or f_yoyakukyotu.dankai = '5' )
