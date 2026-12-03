-- 対象月のコンボ（現行 InitComboBox。取消でないサポートのある予約の利用終了日の年月。並びは年月）
-- 2026-12-04 古屋さん依頼「サポート：No.40 サポートサービス収入確定・支払」
SELECT DISTINCT left(trim(to_char(f_yoyakukyotu.endymd, '00000000')), 6) AS 対象処理月
  FROM f_supports INNER JOIN f_yoyakukyotu ON f_supports.ynendo = f_yoyakukyotu.ynendo AND f_supports.yrenbn = f_yoyakukyotu.yrenbn
 WHERE f_supports.torflg = 0
 ORDER BY 対象処理月
