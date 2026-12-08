-- 名前・カナ・メール・電話を基幹の値で上書きする（現行 3。パスワードは Web 側のまま）
-- 2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」（現行 CusSyncProg の FrmMain.vb）
UPDATE web_kokyaku SET kokkj = :kokkj, kokkn = :kokkn, mail1_1 = :mail1_1, daitel = :daitel WHERE kokcd = :kokcd
