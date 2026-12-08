-- 空いていなかった区分を NG（ustatus = 9）にする（現行 SetSta9）
-- 2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」（現行 ResUpdateProc の Form1.vb）
UPDATE web_mousikomi SET ustatus = 9
 WHERE wentymd = :wentymd AND wenthms = :wenthms AND wno = :wno AND kokcd = :kokcd
