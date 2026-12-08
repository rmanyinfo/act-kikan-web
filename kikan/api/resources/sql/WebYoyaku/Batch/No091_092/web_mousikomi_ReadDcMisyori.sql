-- 未処理の直前割引の申込の数（No.91 現行 ResInfCnvProc。1 件でもあれば空き室数を作り直さない）
-- 現行は日付を文字でつなぎ、続く AND との間に空白が無かった（PostgreSQL 15 からは文法エラー）。Web版はバインド
-- 2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」（現行 ResInfCnvProc・ResInfCnvBAProc の FrmMain.vb）
SELECT COUNT(*) AS cnt FROM web_mousikomi WHERE staymd > :today AND ustatus = 0 AND cflg = '1' AND mflg = '0'
