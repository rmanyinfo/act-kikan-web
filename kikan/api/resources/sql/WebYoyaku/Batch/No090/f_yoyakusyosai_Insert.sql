-- 予約詳細を足す（現行 AddYoyakusyosai）
-- 2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」（現行 ResUpdateProc の Form1.vb）
INSERT INTO f_yoyakusyosai(ynendo, yrenbn, yoyeda, siyoub, youbcd, siyouh1, siyouh2, statim, endtim, sisecd, heyacd, entymd)
VALUES(:ynendo, :yrenbn, :yoyeda, :siyoub, :youbcd, :siyouh1, :siyouh2, :statim, :endtim, :sisecd, :heyacd, :entymd)
