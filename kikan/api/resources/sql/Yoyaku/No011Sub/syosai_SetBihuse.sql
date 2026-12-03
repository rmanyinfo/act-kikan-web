-- 予約詳細の備品使用中（bihuse）を付ける・はずす
-- 現行は読んだ予約詳細の bihuse だけを変えて UpdateYoyakuSyosai（全部の列を書く）。Web 版は bihuse の列だけ書く
-- 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）雑収入・設備備品」
UPDATE f_yoyakusyosai SET bihuse = :bihuse WHERE ynendo = :ynendo AND yrenbn = :yrenbn AND yoyeda = :yoyeda
