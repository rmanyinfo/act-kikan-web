-- No.21 直前割引予約管理：空室タブ（現行 MainForm.vb の Reload_Sub。web_akisuu を日付順に。画面は先頭の 8 日分だけ出す）
SELECT taiymd, acnt, pcnt, ncnt FROM web_akisuu ORDER BY taiymd
