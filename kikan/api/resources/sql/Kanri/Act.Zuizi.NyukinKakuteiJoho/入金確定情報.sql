-- 現行テンプレート「入金確定情報.xlsx」の設定シート **CommandText をそのまま写した。2026-12-04 古屋さん依頼「お金：No.27・28・45～52 一覧」
SELECT 
  f_nyukin.nnendo AS 入金年度,
  f_nyukin.nrenbn AS 入金連番,
  f_nyukin.snendo AS 請求年度,
  f_nyukin.srenbn AS 請求連番,
  f_nyukin.seieda AS 請求番号枝番,
  f_nyukin.nyukbn AS 区分,
  f_nyukin.nyuho AS 入金方法,
  f_nyukin.nyukoz AS 入金先口座,
  f_nyukin.nyuymd AS 入金日,
  f_nyukin.siskin AS 施設入金額,
  f_nyukin.syokin AS 諸室入金額,
  f_nyukin.bihkin AS 備品入金額,
  f_nyukin.reikin AS 冷暖房入金額,
  f_nyukin.denkin AS 電気／水道入金額,
  f_nyukin.takin AS その他入金額,
  f_nyukin.azukin AS 預り金,
  f_nyukin.gokkin AS 合計入金額,
  f_nyukin.zandak AS 請求済残高,
  f_nyukin.ryosyu AS 領収書発行フラグ,
  f_nyukin.ryono AS 領収書番号,
  f_nyukin.ryoeda AS 領収書番号枝番,
  f_nyukin.kincd AS 金融機関コード,
  f_nyukin.kinnm AS 金融機関名,
  f_nyukin.sitecd AS 支店コード,
  f_nyukin.sitenm AS 支店名,
  f_nyukin.kousyb AS 口座種別,
  f_nyukin.kouno AS 口座番号,
  f_nyukin.koukn AS 口座名義カナ,
  f_nyukin.syorib AS 入金処理日,
  f_nyukin.kakflg AS 確定処理フラグ,
  f_nyukin.kakymd AS 確定処理日,
  f_nyukin.keiflg AS 入金計上フラグ,
  f_nyukin.keijob AS 入金計上日,
  f_nyukin.kanmeb AS 還付明細出力日,
  f_nyukin.rewymd AS 最終更新日,
  f_nyukin.entymd AS 登録年月日,
  f_nyukin.henkbn AS 変更区分,
  f_nyukin.biko AS 備考,
  f_yoyakukyotu.endymd AS 使用終了日,
  CASE WHEN f_nyukin.kakymd <= f_yoyakukyotu.endymd THEN f_nyukin.gokkin - f_nyukin.azukin
       ELSE 0 END 前受金,
  CASE WHEN f_nyukin.kakymd <= f_yoyakukyotu.endymd THEN 0
       ELSE f_nyukin.gokkin - f_nyukin.azukin END 未収金 ,
  CASE WHEN f_nyukin.zei = 0 THEN 5 ELSE f_nyukin.zei  END 税率 
FROM 
  f_nyukin
LEFT JOIN f_yoyakukyotu ON 
  f_nyukin.snendo = f_yoyakukyotu.ynendo AND
  f_nyukin.srenbn = f_yoyakukyotu.yrenbn
WHERE 
  f_nyukin.kakflg = 2 AND (f_nyukin.gokkin >= 0 OR (f_nyukin.gokkin < 0 and f_nyukin.seikbn = 0))
