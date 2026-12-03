-- 駐車場の一覧（現行 f_yoyaku_Cyusyajyochk.sql）。条件は No024SonotaRepository::cyusyaList で足す（入金日・計上日・予約番号）
-- 2026-12-03 古屋さん依頼「お金：No.24 その他使用料」
SELECT DISTINCT
  trim(to_char(f_seikyu.snendo, '00')) || trim(to_char(f_seikyu.srenbn, '00000')) || '-' || trim(to_char(f_seikyu.seieda, '00')) AS seino,
  f_nyukin.nyuymd,
  f_yoyakukyotu.kokcd, f_yoyakukyotu.kokkj,
  f_yoyakukyotu.staymd AS keiymd,
  f_yoyakukyotu.gokeir AS kingaku,
  f_seikyu.gokein AS nyukin,
  CASE WHEN f_nyukin.nyuho = '0' THEN '現金' ELSE '振込' END AS nyuho,
  kouza.nihong AS kouza,
  CASE WHEN f_seikyu.nyusta = '1' THEN '一部' ELSE '完納' END AS jyotai
FROM f_yoyakukyotu
LEFT JOIN f_yoyakusyosai ON f_yoyakukyotu.ynendo = f_yoyakusyosai.ynendo AND f_yoyakukyotu.yrenbn = f_yoyakusyosai.yrenbn
LEFT JOIN f_seikyu ON f_yoyakukyotu.ynendo = f_seikyu.snendo AND f_yoyakukyotu.yrenbn = f_seikyu.srenbn
LEFT JOIN f_nyukin ON f_yoyakukyotu.ynendo = f_nyukin.snendo AND f_yoyakukyotu.yrenbn = f_nyukin.srenbn
LEFT JOIN m_code AS kouza ON f_nyukin.nyukoz = to_number(kouza.cd, '00') AND kouza.cdsyu = 'NYUKOZ'
INNER JOIN (
  SELECT A.snendo, A.srenbn, A.seieda, max(A.nyuymd) AS mymd FROM f_nyukin A GROUP BY A.snendo, A.srenbn, A.seieda
) C ON f_nyukin.snendo = C.snendo AND f_nyukin.srenbn = C.srenbn AND f_nyukin.seieda = C.seieda AND f_nyukin.nyuymd = C.mymd
INNER JOIN (
  SELECT B.snendo, B.srenbn, B.seieda, max(B.nrenbn) AS nren FROM f_nyukin B GROUP BY B.snendo, B.srenbn, B.seieda
) D ON f_nyukin.snendo = D.snendo AND f_nyukin.srenbn = D.srenbn AND f_nyukin.seieda = D.seieda AND f_nyukin.nrenbn = D.nren
WHERE f_yoyakukyotu.mokucd = '99' AND f_yoyakukyotu.saiji = '3' AND f_yoyakukyotu.moyonm LIKE '%月極駐車場%'
