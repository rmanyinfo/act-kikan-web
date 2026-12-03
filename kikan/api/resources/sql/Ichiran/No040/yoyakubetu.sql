-- 予約別の一覧（現行リソース f_yoyakukyotu_yoyakubetu_tab.sql を写した。後ろに画面で決めた WHERE・ORDER BY を付ける）
-- 2026-12-04 古屋さん依頼「サポート：No.40 サポートサービス収入確定・支払」
SELECT distinct   
  CASE WHEN f_supports.kakflg = 0 THEN '未処理' 
       WHEN f_supports.kakflg = 1 THEN '処理中' 
       WHEN f_supports.kakflg = 2 THEN '確定済' 
       ELSE '確定取消' END AS 状態,  
  Trim(to_char(f_yoyakukyotu.ynendo, '00')) || Trim(to_char(f_yoyakukyotu.yrenbn, '00000')) AS 予約番号, 
  trim(to_char(f_yoyakukyotu.endymd,'00000000'))  AS 利用終了日,  
  f_yoyakukyotu.kokkj AS 顧客名,  
  f_yoyakukyotu.sgokeir + f_yoyakukyotu.stesryo AS サポートサービス料,  
  f_yoyakukyotu.sgokeir AS 預り金 ,  
  f_yoyakukyotu.stesryo AS 手数料,     
  f_supports.kakflg AS kakflg,  
  f_yoyakukyotu.ynendo AS ynendo,    
  f_yoyakukyotu.yrenbn AS yrenbn,  
  f_supports.dnendo AS dnendo,    
  f_supports.drenbn AS drenbn,    
  f_supports.nnendo AS nnendo,    
  f_supports.nrenbn AS nrenbn 
FROM   f_yoyakukyotu    
  INNER JOIN  f_supports on          
        f_yoyakukyotu.ynendo = f_supports.ynendo  
  AND   f_yoyakukyotu.yrenbn = f_supports.yrenbn 
  AND   f_supports.torflg = 0
  AND   f_yoyakukyotu.dankai <> 'M'
