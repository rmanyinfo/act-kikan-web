-- 予約状況（空いているか）（現行 ChkAkiProc・ResUpdateProc_NEW）
-- 2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」（現行 ResUpdateProc の Form1.vb）
SELECT yoyano1, yoyano2, yoyano3 FROM f_yoyakujyokyo WHERE sisecd = :sisecd AND heyacd = :heyacd AND taiymd = :taiymd
