-- 預り金情報（現行 FormAzukin の f_nyukin_Azukin_Read。顧客の一番新しい入金が預り金（区分 1〜4）ならその 1 行）
-- 「残高 0 を表示しない」（現行 chkZandak）は画面で隠れていて押せない（押すと SQL の誤りで読めない作り）ので作らない
-- 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）預り金」
SELECT
  trim(to_char(n1.snendo, '00'))||trim(to_char(n1.srenbn, '00000'))||'-'||trim(to_char(n1.seieda, '00')) AS azuno,
  m_code.nihong AS azukbn,
  overlay(overlay(Trim(to_char(n1.nyuymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS nyuymd,
  CASE WHEN n1.gokkin <> 0 THEN TO_CHAR(n1.gokkin, '999,999,999')
       ELSE CASE WHEN n1.azukin <> 0 THEN TO_CHAR(n1.azukin, '999,999,999') ELSE '0' END
  END AS nyukin,
  TO_CHAR(f_seikyu.azuzan, '999,999,999') AS azuzan,
  overlay(overlay(Trim(to_char(n1.rewymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS rewymd,
  n1.biko AS biko
FROM (
  SELECT f_nyukin.* FROM f_nyukin
  LEFT JOIN f_yoyakukyotu ON f_nyukin.snendo = f_yoyakukyotu.ynendo AND f_nyukin.srenbn = f_yoyakukyotu.yrenbn
  WHERE f_yoyakukyotu.kokcd = :kokcd
  ORDER BY nnendo DESC, nrenbn DESC LIMIT 1
) AS n1
LEFT JOIN m_code ON m_code.cdsyu = 'AZUKBN' AND m_code.cd = trim(to_char(n1.azukbn, '0'))
LEFT JOIN f_yoyakukyotu ON n1.snendo = f_yoyakukyotu.ynendo AND n1.srenbn = f_yoyakukyotu.yrenbn
LEFT JOIN f_seikyu ON n1.snendo = f_seikyu.snendo AND n1.srenbn = f_seikyu.srenbn AND n1.seieda = f_seikyu.seieda
WHERE (n1.azukbn = '1' OR n1.azukbn = '2' OR n1.azukbn = '3' OR n1.azukbn = '4')
  AND f_yoyakukyotu.kokcd = :kokcd2
ORDER BY azuno DESC, nyuymd
