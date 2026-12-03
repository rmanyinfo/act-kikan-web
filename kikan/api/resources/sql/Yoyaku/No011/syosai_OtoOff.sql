-- 予約詳細の音注意をはずす（現行 OTO_UPDATE：f_yoyakusyosai_can_Update.sql の @CANC に「otoflg=0」を入れたもの）
-- 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）他部屋規制」
UPDATE f_yoyakusyosai SET otoflg = 0 WHERE ynendo = :ynendo AND yrenbn = :yrenbn AND yoyeda = :yoyeda
