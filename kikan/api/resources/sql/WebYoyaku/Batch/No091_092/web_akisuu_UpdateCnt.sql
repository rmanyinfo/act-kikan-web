-- 空き室数を書く（No.91・92。現行は午前・午後・夜で 3 本の UPDATE。Web版は 1 本。数えて 0 の時間帯は 0 のまま＝現行と同じ）
-- 2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」（現行 ResInfCnvProc・ResInfCnvBAProc の FrmMain.vb）
UPDATE web_akisuu SET acnt = :acnt, pcnt = :pcnt, ncnt = :ncnt WHERE taiymd = :taiymd
