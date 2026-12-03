-- No.13 予約変更履歴（現行 Resources\f_yoyakuhenkorireki_Read.sql。予約番号・枝番の条件を文字でつないでいたのを :名前 にした）
--   予約番号は履歴の側（f_yoyakuhenkorireki）で絞る（現行どおり。履歴が無ければ 0 件）
--   並びは枝番（現行 ORDER BY 枝番）。同じ枝番の中は変更日・最終更新日の順にした（現行は決まっていない）
-- 2026-12-03 古屋さん依頼「予約の残り No.13 予約変更履歴」
SELECT * FROM (
SELECT 
  f_yoyakukyotu.kokkj AS 顧客名,
  f_yoyakukyotu.moyonm AS 催物名,
  f_yoyakuhenkorireki.ynendo AS 年度, 
  f_yoyakuhenkorireki.yrenbn AS 連番, 
  f_yoyakuhenkorireki.yoyeda AS 枝番, 
  overlay(overlay(Trim(to_char(f_yoyakuhenkorireki.chgymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 変更日,
  f_yoyakuhenkorireki.chgcd AS 変更者コード, 
  m_code.nihong AS 取扱者 ,
  f_yoyakuhenkorireki.chgnm AS 変更項目名, 
  f_yoyakuhenkorireki.chgkbn AS 変更項目区分,
  f_yoyakuhenkorireki.maesuj AS 変更前数字, 
  f_yoyakuhenkorireki.maekbn AS 変更前区分,
  f_yoyakuhenkorireki.atosuj AS 変更後数字, 
  f_yoyakuhenkorireki.atokbn AS 変更後区分,
  f_yoyakuhenkorireki.wsid AS 変更端末ID, 
  f_yoyakuhenkorireki.rewymd AS 最終更新日,
  f_yoyakuhenkorireki.entymd AS 登録年月日,
  f_yoyakuhenkorireki.chgymd AS q_chgymd
FROM 
  f_yoyakukyotu
LEFT JOIN
  f_yoyakuhenkorireki ON 
  f_yoyakukyotu.ynendo = f_yoyakuhenkorireki.ynendo AND 
  f_yoyakukyotu.yrenbn = f_yoyakuhenkorireki.yrenbn 
LEFT JOIN
  m_code ON
  f_yoyakuhenkorireki.chgcd = to_number(m_code.cd, '00000') AND 
  m_code.cdsyu = 'OPECD'
WHERE
  f_yoyakuhenkorireki.ynendo = :yn AND f_yoyakuhenkorireki.yrenbn = :yr
  AND (CAST(:edas AS integer) IS NULL OR f_yoyakuhenkorireki.yoyeda >= CAST(:edas2 AS integer))
  AND (CAST(:edae AS integer) IS NULL OR f_yoyakuhenkorireki.yoyeda <= CAST(:edae2 AS integer))
) AS Q ORDER BY 枝番, q_chgymd, 最終更新日
