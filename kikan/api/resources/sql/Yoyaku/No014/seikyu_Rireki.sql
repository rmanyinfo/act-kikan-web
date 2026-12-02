-- 料金履歴（現行 Resources/f_seikyu_Read.sql。'@YOYBN' の文字列置換をバインドに変えた）
-- 2026-12-02 古屋さん依頼「No.14 顧客登録の残りを作る」
SELECT 
    sn.請求番号 as 請求番号, 
    sn.参照請求番号 as 参照請求番号, 
    sn.参照枝番 as 参照枝番, 
    sn.種類 as 種類, 
    sn.金額 as 金額, 
    sn.請求日 as 請求日, 
    sn.納期日 as 納期日, 
    sn.入金日 as 入金日, 
    sn.状態 as 状態,
    sn.入金確定フラグ AS 入金確定フラグ,
    sn.入金確定日 AS 入金確定日
  FROM f_yoyakukyotu 
  LEFT JOIN ( SELECT
                  S1.請求番号 as 請求番号, 
                  S1.参照請求番号 as 参照請求番号, 
                  S1.参照枝番 as 参照枝番, 
                  S1.種類 as 種類, 
                  S1.金額 as 金額, 
                  S1.請求日 as 請求日, 
                  S1.納期日 as 納期日, 
                  n3.nyuymd as 入金日, 
                  S1.状態 as 状態,
                  n3.kakflg AS 入金確定フラグ,
                  n3.kakymd AS 入金確定日
                FROM ( SELECT 
                           trim(to_char(f_seikyu.snendo, '00'))||trim(to_char(f_seikyu.srenbn, '00000'))|| '-' ||trim(to_char(f_seikyu.seieda, '00')) AS 請求番号, 
                           trim(to_char(f_seikyu.snendo, '00'))||trim(to_char(f_seikyu.srenbn, '00000')) AS 参照請求番号, 
                           trim(to_char(f_seikyu.seieda, '000')) AS 参照枝番, 
                           CASE WHEN f_seikyu.seisyu = '3' Then
                                '3割'
                           ELSE
                                CASE WHEN f_seikyu.seisyu = '7' Then
                                     '7割'
                                ELSE
                                     CASE WHEN f_seikyu.seisyu = 'Z' Then
                                          '全額'
                                     ELSE
                                          CASE WHEN f_seikyu.seisyu = 'S' Then
                                               '精算'
                                          ELSE
                                               '市負'
                                          END
                                     END
                                END 
                           END AS 種類, 
                           TO_CHAR(f_seikyu.gokeis, '999,999,999') AS 金額, 
                           overlay(overlay(Trim(to_char(f_seikyu.seikyb, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 請求日, 
                           overlay(overlay(Trim(to_char(f_seikyu.nouki, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS 納期日,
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
                           END AS 状態,
                           snendo,srenbn,seieda
                         FROM f_seikyu WHERE gokeis <> 0 
                     ) as S1 
                LEFT JOIN ( select n2.nbango,n1.kakflg,n1.kakymd,n2.snendo,n2.srenbn,n2.seieda ,
                               overlay(overlay(Trim(to_char(n1.nyuymd, '00000000')) placing '/' from 7 for 0) placing '/' from 5 for 0) AS nyuymd
                              FROM ( SELECT max(trim(to_char(f_nyukin.nnendo, '00'))||trim(to_char(f_nyukin.nrenbn, '00000'))) as nbango,
                                            max(snendo) as snendo,
                                            max(srenbn) as srenbn,
                                            max(seieda) as seieda
                                       FROM f_nyukin 
                                       GROUP BY f_nyukin.snendo,f_nyukin.srenbn,f_nyukin.seieda
                                   ) n2
                              LEFT JOIN  f_nyukin as n1 ON 
                                   n2.nbango = trim(to_char(n1.nnendo , '00'))||trim(to_char(n1.nrenbn , '00000'))
                          ) as n3 ON
                                     S1.snendo = n3.snendo AND
                                     S1.srenbn = n3.srenbn AND
                                     S1.seieda = n3.seieda
            ) as sn ON
                       trim(to_char(ynendo, '00'))||trim(to_char(yrenbn, '00000')) = 参照請求番号
WHERE 
 f_yoyakukyotu.kokcd = :kokcd AND
-- f_yoyakukyotu.torflg <> '2' AND 
 f_yoyakukyotu.moyonm != '預り金' AND 
 trim(to_char(ynendo, '00'))||trim(to_char(yrenbn, '00000')) = 参照請求番号
 
ORDER BY 請求番号 DESC