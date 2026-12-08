-- 未処理の指示（現行 ResUpdateProc_NEW の sSQL0）。登録日時・顧客の順
-- 2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」（現行 ResUpdateProc の Form1.vb）
SELECT entymd, enthms, wentymd, wenthms, kokcd, siji, wno FROM web_siji WHERE delflg = 0 ORDER BY entymd, enthms, kokcd
