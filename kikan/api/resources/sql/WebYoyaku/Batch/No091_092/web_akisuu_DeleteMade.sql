-- 今日以前の空き室数を消す（No.92。当日は予約できないようにする＝現行 2013-07-16 の仕様）
-- 2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」（現行 ResInfCnvProc・ResInfCnvBAProc の FrmMain.vb）
DELETE FROM web_akisuu WHERE taiymd <= :today
