-- その日の空き室数を消す（No.92 の 7 日後）
-- 2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」（現行 ResInfCnvProc・ResInfCnvBAProc の FrmMain.vb）
DELETE FROM web_akisuu WHERE taiymd = :taiymd
