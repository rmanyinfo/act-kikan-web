-- 処理状況：確定取消中の年月（現行 Init_Shorijoukyou）
-- 2026-12-04 古屋さん依頼「サポート：No.40 サポートサービス収入確定・支払」
SELECT DISTINCT left(trim(to_char(endymd, '00000000')), 6) AS 年月 FROM f_yoyakukyotu
 INNER JOIN f_supports ON f_supports.ynendo = f_yoyakukyotu.ynendo AND f_supports.yrenbn = f_yoyakukyotu.yrenbn
 WHERE f_supports.kakflg = 3 AND f_yoyakukyotu.endymd <> 0 AND f_supports.torflg = 0
 ORDER BY 年月 ASC
