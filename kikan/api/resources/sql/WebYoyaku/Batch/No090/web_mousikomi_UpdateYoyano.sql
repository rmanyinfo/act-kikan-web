-- 申込に年度（使用年の 4 けた。現行のまま）と予約番号の連番を書く（現行 ResUpdateProc_NEW）
-- 2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」（現行 ResUpdateProc の Form1.vb）
UPDATE web_mousikomi SET ynendo = :ynendo, yrenbn = :yrenbn
 WHERE wentymd = :wentymd AND wenthms = :wenthms AND kokcd = :kokcd
