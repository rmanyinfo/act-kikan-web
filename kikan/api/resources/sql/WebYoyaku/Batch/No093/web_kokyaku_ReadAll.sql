-- Web予約の会員を全部読む（現行 1：基幹の写しに入れる元）
-- 2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」（現行 CusSyncProg の FrmMain.vb）
SELECT kokcd, kokkj, kokkn, mail1_1, daitel, pass FROM web_kokyaku ORDER BY kokcd
