-- 請求対象検索：予約共通（現行 f_yoyakukyotuDAO.ReadYoyakuKyotu の、次回請求種類に使う列）
-- 2026-12-04 古屋さん依頼「お金：No.25・26 検索」
SELECT ynendo, yrenbn, dankai, kounou, tekiflg, saiji, gokeir
FROM f_yoyakukyotu
WHERE ynendo * 100000 + yrenbn = ANY(CAST(:keys AS integer[]))
