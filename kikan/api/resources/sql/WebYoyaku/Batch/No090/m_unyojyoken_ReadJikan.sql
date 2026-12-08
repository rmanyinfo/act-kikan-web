-- 運用条件の時間帯の時刻（現行 AddYoyakusyosai。時間区分 1 は 1 組目、2 は 2 組目を使う。現行は並び指定なしの先頭の行）
-- 2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」（現行 ResUpdateProc の Form1.vb）
SELECT asta1, aend1, psta1, pend1, nsta1, nend1, asta2, aend2, psta2, pend2, nsta2, nend2 FROM m_unyojyoken LIMIT 1
