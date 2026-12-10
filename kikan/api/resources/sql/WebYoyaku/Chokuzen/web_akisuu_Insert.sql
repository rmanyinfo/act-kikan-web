-- No.21 直前割引予約管理：空室更新（現行 VacantUpdate_Click。1 日分。空欄は 0 にして入れる）
INSERT INTO web_akisuu (taiymd, acnt, pcnt, ncnt) VALUES (:taiymd, :acnt, :pcnt, :ncnt)
