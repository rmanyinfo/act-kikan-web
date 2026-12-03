-- 現行テンプレート「預り金返金一覧表.xlsx」の設定シート **CommandText をそのまま写した。2026-12-04 古屋さん依頼「お金：No.27・28・45～52 一覧」
SELECT 
overlay(overlay(Trim(to_char(f_nyukin.nyuymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS "還付発生日",
 Trim(to_char(f_nyukin.snendo,'00')) || Trim(to_char(f_nyukin.srenbn, '00000')) AS "予約番号",
overlay(overlay(Trim(to_char(ex.minnyuymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS "入金日",
 f_yoyakukyotu.kokcd AS "顧客コード",
 f_yoyakukyotu.kokkj AS "顧客名称",
case f_yoyakukyotu.moyonm WHEN '預り金' THEN m_kokyaku.addr1 || m_kokyaku.addr2 || m_kokyaku.addr3 || m_kokyaku.addr4
                                       ELSE f_yoyakukyotu.addr1 || f_yoyakukyotu.addr2 || f_yoyakukyotu.addr3 || f_yoyakukyotu.addr4 END AS "顧客住所",
case f_yoyakukyotu.moyonm WHEN '預り金' THEN m_kokyaku.rentel_1 ELSE f_yoyakukyotu.rentel END AS "顧客電話番号",
case f_yoyakukyotu.moyonm WHEN '預り金' THEN '預り金' ELSE '' END AS "預り金",
 f_nyukin.gokkin AS "返金金額"
FROM 
    f_nyukin
LEFT JOIN f_seikyu ON 
  f_nyukin.snendo = f_seikyu.snendo AND
  f_nyukin.srenbn = f_seikyu.srenbn AND
  f_nyukin.seieda = f_seikyu.seieda
LEFT JOIN f_yoyakukyotu ON 
  f_nyukin.snendo = f_yoyakukyotu.ynendo AND 
  f_nyukin.srenbn = f_yoyakukyotu.yrenbn
LEFT JOIN m_kokyaku ON 
  f_yoyakukyotu.kokcd = m_kokyaku.kokcd 
LEFT JOIN ( SELECT n1.snendo, n1.srenbn, min(n1.nyuymd) as minnyuymd from f_nyukin AS n1 GROUP BY n1.snendo, n1.srenbn
          ) AS ex ON f_nyukin.snendo = ex.snendo AND 
                     f_nyukin.srenbn = ex.srenbn 
WHERE
 (f_nyukin.seikbn = 1 AND f_yoyakukyotu.moyonm != '預り金') OR
 (f_nyukin.nyukbn = 1 AND f_yoyakukyotu.moyonm = '預り金')
