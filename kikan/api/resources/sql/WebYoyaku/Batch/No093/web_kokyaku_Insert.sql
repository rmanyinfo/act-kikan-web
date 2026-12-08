-- 基幹にあって Web に無い顧客を会員に足す（現行 2。パスワードは空＝Web では「パスワード再設定」から始める）
-- 2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」（現行 CusSyncProg の FrmMain.vb）
INSERT INTO web_kokyaku(kokcd, kokkj, kokkn, mail1_1, daitel, pass) VALUES(:kokcd, :kokkj, :kokkn, :mail1_1, :daitel, '')
