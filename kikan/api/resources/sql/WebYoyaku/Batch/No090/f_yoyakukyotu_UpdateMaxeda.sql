-- 予約共通の最大枝番を、実際に入った枝番の数にする（現行 UpdateEdaNoProc）
-- 2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」（現行 ResUpdateProc の Form1.vb）
UPDATE f_yoyakukyotu SET maxeda = :maxeda WHERE ynendo = :ynendo AND yrenbn = :yrenbn
