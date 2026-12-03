-- 提携企業別の一覧（現行リソース f_yoyakukyotu_teikeibetu_tab.sql を写した。後ろに画面で決めた HAVING・ORDER BY を付ける）
-- 2026-12-04 古屋さん依頼「サポート：No.40 サポートサービス収入確定・支払」
SELECT 
  CASE WHEN f_supports.kakflg = 0 THEN '未処理' 
  WHEN f_supports.kakflg = 1 THEN '処理中' 
  WHEN f_supports.kakflg = 2 THEN '確定済'  
  ELSE '確定取消' END AS 状態,
  Trim(to_char(f_yoyakukyotu.ynendo, '00')) || Trim(to_char(f_yoyakukyotu.yrenbn, '00000')) AS 予約番号,
  trim(to_char(f_yoyakukyotu.endymd,'00000000'))  AS 利用終了日, 
  m_code.nihong AS 提携企業名,
  f_yoyakukyotu.kokkj AS 顧客名,
  sum(f_supports.servgk +  f_supports.tesugk) AS サポートサービス料, 
  sum(f_supports.servgk )  AS 預り金,
  sum(f_supports.tesugk) AS 手数料, 
  CASE WHEN f_supports.sihaymd = 0 THEN '' 
  ELSE trim(to_char(f_supports.sihaymd,'00000000'))  END AS 支払日, 
  f_supports.kakflg AS kakflg, 
  f_yoyakukyotu.ynendo AS ynendo, 
  f_yoyakukyotu.yrenbn AS yrenbn, 
  f_supports.tkigyo As tkigyo_cd,
  f_supports.sdnendo AS sdnendo, 
  f_supports.sdrenbn AS sdrenbn, 
  f_supports.snnendo AS snnendo, 
  f_supports.snrenbn AS snrenbn
FROM   f_yoyakukyotu 
    INNER JOIN  f_supports on   
          f_yoyakukyotu.ynendo = f_supports.ynendo  
    AND   f_yoyakukyotu.yrenbn = f_supports.yrenbn   
    And f_supports.torflg = 0
	AND f_yoyakukyotu.dankai <> 'M'   
    INNER JOIN  m_code     on   m_code.cdsyu = 'TKIGYO'      
    AND   m_code.cd    = f_supports.tkigyo
WHERE f_yoyakukyotu.gyocd <> 12 
group by 状態,予約番号,利用終了日,提携企業名,顧客名,f_supports.kakflg,f_yoyakukyotu.ynendo,f_yoyakukyotu.yrenbn,tkigyo_cd,支払日,sdnendo,sdrenbn,snnendo,snrenbn

