-- 変更取消申込書の「変更前」の候補（現行 Resources\f_henkoComboInit.sql。文字をつないでいたのを :名前 にした）
-- 2026-12-03 古屋さん依頼「No.8・No.11 区切り6（帳票）」
SELECT DISTINCT hen_ymdhms as 変更年月日,hen_out as 出力書式 FROM f_yoyakuhenko 
WHERE  ynendo = :yn AND yrenbn = :yr ORDER BY hen_ymdhms
