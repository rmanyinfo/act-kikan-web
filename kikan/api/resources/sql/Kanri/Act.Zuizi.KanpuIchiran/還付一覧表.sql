-- 現行テンプレート「還付一覧表.xlsx」の設定シート **CommandText をそのまま写した。2026-12-04 古屋さん依頼「お金：No.27・28・45～52 一覧」
 SELECT 
 overlay(overlay(Trim(to_char(f_nyukin.nyuymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS "還付発生日",
 Trim(to_char(f_nyukin.snendo,'00')) || Trim(to_char(f_nyukin.srenbn, '00000')) AS "予約番号",
 overlay(overlay(Trim(to_char(f_yoyakukyotu.endymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS "利用終了日",
 f_yoyakukyotu.kokcd AS "顧客コード",
 f_yoyakukyotu.kokkj AS "顧客名称",
 f_yoyakukyotu.addr1 || f_yoyakukyotu.addr2 || 
 f_yoyakukyotu.addr3 || f_yoyakukyotu.addr4 AS "顧客住所",
 f_yoyakukyotu.rentel AS "顧客電話番号",
 f_nyukin.gokkin AS "入金金額"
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
  f_yoyakukyotu.kokcd = m_kokyaku.kokcd AND 
  f_yoyakukyotu.kokkj = m_kokyaku.kokkj

WHERE
 (f_nyukin.seikbn = 1 AND f_yoyakukyotu.moyonm != '預り金')
