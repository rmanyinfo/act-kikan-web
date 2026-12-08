-- 基幹に無い（削除済みの）顧客を会員から消す（現行 4）
-- 2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」（現行 CusSyncProg の FrmMain.vb）
DELETE FROM web_kokyaku WHERE kokcd = :kokcd
