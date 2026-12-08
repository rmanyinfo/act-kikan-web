-- 予約状況の予約番号・枝番（現行 SetCancel）
-- 2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」（現行 ResUpdateProc の Form1.vb）
SELECT yoyano1, yoyeda1, yoyano2, yoyeda2, yoyano3, yoyeda3 FROM f_yoyakujyokyo WHERE sisecd = :sisecd AND heyacd = :heyacd AND taiymd = :taiymd
