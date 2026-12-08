-- 見積照会の一覧（現行 Act.Yoyaku.MitumoriSyokai の f_mitumori_Ichiran_Read.sql。@YOYBN〜@MEMO は下の WHERE の印に置き換えて値はバインドで渡す）
-- 2026-12-03 古屋さん依頼「見積 No.18 見積照会」
SELECT 
  f_mitumori.mituno AS 見積番号,
  f_mitumori.gokeir AS 見積金額,
  CASE WHEN f_mitumori.syurui = 0 
    THEN ''
    ELSE 
      CASE WHEN f_mitumori.syurui = 1 
        THEN 'のみ'
        ELSE 'サポ' 
      END
  END AS 種類, 
  CASE WHEN f_mitumori.dayvis = 0 
    THEN ''
    ELSE '*' 
  END AS ＊ 
FROM 
  f_mitumori
LEFT JOIN
  f_mitumorimeisai ON 
  f_mitumorimeisai.mituno = f_mitumori.mituno

WHERE
  1 = 1
  /*WHERE*/
GROUP BY 
  f_mitumori.mituno,
  f_mitumori.gokeir,
  f_mitumori.dayvis,
  f_mitumori.syurui
