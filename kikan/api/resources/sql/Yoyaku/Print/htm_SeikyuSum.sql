-- 請求済額（現行 Resources\f_seikyu_sum.sql。予約番号は文字でつないでいたのを snendo・srenbn で絞る）
-- 2026-12-03 古屋さん依頼「No.8・No.11 区切り6（帳票）」
SELECT 
  COALESCE(SUM(f_seikyu.gokeis),0)as seikyuZG 
FROM 
  f_seikyu
LEFT JOIN
  f_yoyakukyotu ON
  f_seikyu.snendo = f_yoyakukyotu.ynendo AND
  f_seikyu.srenbn = f_yoyakukyotu.yrenbn
WHERE f_seikyu.snendo = :yn AND f_seikyu.srenbn = :yr
