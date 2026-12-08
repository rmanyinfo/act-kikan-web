-- 基幹 DB の web_kokyaku（写し）に Web予約の会員を 1 行入れる（現行 1）
-- 2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」（現行 CusSyncProg の FrmMain.vb）
INSERT INTO web_kokyaku(kokcd, kokkj, kokkn, mail1_1, daitel, pass) VALUES(:kokcd, :kokkj, :kokkn, :mail1_1, :daitel, :pass)
