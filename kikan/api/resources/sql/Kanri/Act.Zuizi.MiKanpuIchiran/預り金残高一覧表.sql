-- 現行テンプレート「預り金残高一覧表.xlsx」の設定シート **CommandText をそのまま写した。2026-12-04 古屋さん依頼「お金：No.27・28・45～52 一覧」
SELECT 
  Trim(to_char(f_nyukin.snendo, '00')) || Trim(to_char(f_nyukin.srenbn,'00000')) ||
  '-' || Trim(to_char(f_nyukin.seieda,'00')) as 預り金番号,
  f_yoyakukyotu.kokkj as 顧客名,
  f_yoyakukyotu.kokcd as 顧客コード,
  CASE WHEN f_nyukin.azukin > 0 AND f_nyukin.sazukin = 0 THEN '一般' 
       WHEN f_nyukin.sazukin > 0 AND f_nyukin.azukin = 0 THEN 'サポート' 
       ELSE '' END 預り金区分,
  f_yoyakukyotu.seikyubiko as 備考,
  overlay(overlay(Trim(to_char(f_nyukin.nyuymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0)  as 入金日,
  overlay(overlay(Trim(to_char(f_nyukin.nyuymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0)  as 返金日,
  f_seikyu.gokeis as 入金額,
  COALESCE(CASE f_yoyakukyotu.moyonm WHEN '預り金' THEN -(f_yoyakukyotu.seisum - COALESCE(f_nyukin_sum_kanpu.gokkin,0) - COALESCE(f_nyukin_sum_nyukin.gokkin,0))
                                         ELSE f_seikyu.gokein END,0) AS 返金済額,
  COALESCE(CASE f_yoyakukyotu.moyonm WHEN '預り金' THEN - (COALESCE(f_nyukin_sum_kanpu.gokkin,0) + COALESCE(f_nyukin_sum_nyukin.gokkin,0))
                                         ELSE f_seikyu.gokeis - f_seikyu.gokein END,0) AS 残高,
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
LEFT JOIN 
  (SELECT
     snendo,
     srenbn,
     sum(gokkin) AS gokkin 
  FROM 
    f_nyukin 
  WHERE 
    nyukbn = 1
  GROUP BY
    snendo,
    srenbn
  ) AS f_nyukin_sum_kanpu ON f_seikyu.snendo = f_nyukin_sum_kanpu.snendo AND
                             f_seikyu.srenbn = f_nyukin_sum_kanpu.srenbn
LEFT JOIN 
  (SELECT
     snendo,
     srenbn,
     sum(gokkin) AS gokkin 
  FROM 
    f_nyukin 
  WHERE 
    nyukbn = 0
  GROUP BY
    snendo,
    srenbn
  ) AS f_nyukin_sum_nyukin ON f_seikyu.snendo = f_nyukin_sum_nyukin.snendo AND
                              f_seikyu.srenbn = f_nyukin_sum_nyukin.srenbn
LEFT JOIN f_nyukin ON 
  f_seikyu.snendo = f_nyukin.snendo AND
  f_seikyu.srenbn = f_nyukin.srenbn                              
WHERE
  f_seikyu.seikbn = 1
AND
  f_seikyu.nyusta != 3
AND 
  f_yoyakukyotu.moyonm = '預り金'
