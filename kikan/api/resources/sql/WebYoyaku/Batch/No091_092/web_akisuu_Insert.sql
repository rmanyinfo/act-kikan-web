-- 空き室数の行を空き 0 で足す（No.91・92）
-- 2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」（現行 ResInfCnvProc・ResInfCnvBAProc の FrmMain.vb）
INSERT INTO web_akisuu(taiymd, acnt, pcnt, ncnt) VALUES(:taiymd, 0, 0, 0)
