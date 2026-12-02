-- 予約履歴（現行 Act.Yoyaku.KokyakuTouroku Resources/f_yoyaku_Read.sql。@KOKCD の文字列置換をバインドに変えた）
-- 並びは現行の LoadDataTable の Sort「予約番号 DESC」
-- 2026-12-02 古屋さん依頼「No.14 顧客登録の残りを作る」
SELECT * FROM (
SELECT 
  trim(to_char(f_yoyakukyotu.ynendo, '00'))||trim(to_char(f_yoyakukyotu.yrenbn, '00000')) AS 予約番号, 
  f_yoyakukyotu.moyonm AS 催物名, 
  overlay(overlay(Trim(to_char(f_yoyakukyotu.staymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 開始日, 
  f_yoyakukyotu.renkj AS 連絡者名,
  f_yoyakukyotu.dankai AS 予約段階 
FROM 
  f_yoyakukyotu
WHERE
  1 = 1
  AND f_yoyakukyotu.kokcd = :kokcd
  AND f_yoyakukyotu.moyonm not like '%駐車場%'
  AND f_yoyakukyotu.moyonm not like '%預り金%'
GROUP BY
  trim(to_char(f_yoyakukyotu.ynendo, '00'))||trim(to_char(f_yoyakukyotu.yrenbn, '00000')),
  f_yoyakukyotu.moyonm,
  f_yoyakukyotu.staymd,
  f_yoyakukyotu.renkj,
  f_yoyakukyotu.dankai
) AS Q ORDER BY 予約番号 DESC
