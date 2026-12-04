-- 予約詳細のキャン中の印を 1 つの時間帯だけ書く（現行 chkCanA_UPDATE・chkCanP_UPDATE・chkCanN_UPDATE：f_yoyakusyosai_can_Update.sql の @CANC に「canflg{n} = 0/1」）
-- {N} は 1〜3（A・P・N）。書くのは canflg だけ（現行は更新日を書かない）
-- 2026-12-04 古屋さん依頼「今の遷移、注意とかのポップアップとかも調査して完全に移植するようにして」
UPDATE f_yoyakusyosai SET canflg{N} = :v WHERE ynendo = :ynendo AND yrenbn = :yrenbn AND yoyeda = :yoyeda
