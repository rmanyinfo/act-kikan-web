-- 請求対象検索：市負担（現行 FormSeikyuTaisho.sftnSql）
-- 現行は 6 列目の名前が「請求種類」（ほかは「請求状態」）。そのため一覧の最後に「請求種類」の列が足される（現行のまま）
-- 2026-12-04 古屋さん依頼「お金：No.25・26 検索」。現行の @kijyun（基準日の文字の置き換え）は基準日のバインドにした。担当者の条件はリポジトリで足す
SELECT
 trim(to_char(k.ynendo,'00')) || trim(to_char(k.yrenbn,'00000')) AS 予約番号,
 k.moyonm as 催物名,
 k.staymd as 使用開始日,
 k.endymd as 使用終了日,
 k.kokkj as 顧客名称漢字,
 CASE WHEN k.seiinf = '3' THEN '3割'
      WHEN k.seiinf = '7' THEN '7割'
      WHEN k.seiinf = 'Z' THEN '全額'
      WHEN k.seiinf = 'S' THEN '精算' END 請求種類,
 '市負担' as 次回請求種類,
 k.gokeir as 使用料金,
 k.seisum as 請求済額,
 k.sftng as 市負担額,
 k.nyukin as 入金済額,
 mc.nihong as 担当者
FROM f_yoyakukyotu as k
LEFT JOIN f_yoyakusyosai as s
ON s.ynendo = k.ynendo
AND s.yrenbn = k.yrenbn
AND s.yoyeda = 1
LEFT JOIN m_code as mc
ON k.tantcd1 = mc.cd::integer
AND mc.cdsyu ='OPECD'
WHERE
  NOT (k.torflg = 2 AND k.penar = 0) AND
  NOT (k.seiinf = 'C' or k.seiinf = 'S' ) AND
  k.tekiflg = 1 AND
  k.dankai <> 'M'
