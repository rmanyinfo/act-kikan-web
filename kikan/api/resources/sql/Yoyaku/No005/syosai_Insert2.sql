-- 新規予約の予約詳細（現行 Resources\f_yoyakusyosai_Insert2.sql をそのまま。@名前 → :名前）
-- 2026-12-04 古屋さん依頼「台帳も作って」（区切り3：新規予約）
INSERT INTO f_yoyakusyosai (ynendo, yrenbn, yoyeda, siyoub, youbcd, siyouh1, siyouh2, statim, endtim, sisecd, heyacd, tantou1, rewymd, entymd)
VALUES (:ynendo, :yrenbn, :yoyeda, :siyoub, :youbcd, :siyouh1, :siyouh2, :statim, :endtim, :sisecd, :heyacd, :tantou1, :rewymd, :entymd)
