-- 処理状況：最新収入確定月（現行 Init_Shorijoukyou。確定済のサポートの予約の利用終了日の最大）
-- 2026-12-04 古屋さん依頼「サポート：No.40 サポートサービス収入確定・支払」
SELECT left(trim(to_char(max(endymd), '00000000')), 6) AS 年月 FROM f_yoyakukyotu
 INNER JOIN f_supports ON f_supports.ynendo = f_yoyakukyotu.ynendo AND f_supports.yrenbn = f_yoyakukyotu.yrenbn
 WHERE f_supports.kakflg = 2 AND f_supports.torflg = 0
