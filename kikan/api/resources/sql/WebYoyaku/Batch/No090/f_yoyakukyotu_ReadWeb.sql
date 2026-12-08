-- 同じ Web 申込が基幹に登録済みか（Web版で足した二重登録の防止。前の回で基幹の確定のあと Web予約の確定に失敗したとき）
-- 2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」（現行 ResUpdateProc の Form1.vb）
SELECT ynendo, yrenbn FROM f_yoyakukyotu WHERE webflg = 1 AND wentymd = :wentymd AND wenthms = :wenthms AND kokcd = :kokcd ORDER BY ynendo, yrenbn LIMIT 1
