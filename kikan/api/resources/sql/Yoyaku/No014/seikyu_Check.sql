-- 未納などのアラート（現行 Resources/f_seikyu_ReadCHK.sql。nyusta 0=未納、1=一部、2=過納 で3回読む）
-- 2026-12-02 古屋さん依頼「No.14 顧客登録の残りを作る」
SELECT 
  trim(to_char(f_seikyu.snendo, '00'))||trim(to_char(f_seikyu.srenbn, '00000'))||'-'||trim(to_char(f_seikyu.seieda,'00')) AS 請求番号, 
  CASE WHEN f_seikyu.nyusta = 0 Then
      '未納'
  ELSE
      CASE WHEN f_seikyu.nyusta = 1 Then
          '一部'
      ELSE
          CASE WHEN f_seikyu.nyusta = 2 Then
              '過納'
          ELSE
              CASE WHEN f_seikyu.nyusta = 3 Then
                  '完納'
              ELSE
                  ''
              END
          END 
      END 
  END AS 状態 
FROM 
  f_seikyu
LEFT JOIN
  f_yoyakukyotu ON
  f_seikyu.snendo = f_yoyakukyotu.ynendo AND
  f_seikyu.srenbn = f_yoyakukyotu.yrenbn
WHERE f_yoyakukyotu.kokcd = :kokcd AND f_seikyu.nyusta = :nyusta
  