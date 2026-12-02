-- 同じ予約の詳細（現行 f_yoyakusyosai_ReadList。判定に使う列だけ）
-- 2026-12-02 古屋さん依頼「料金計算の共通部分」
SELECT ynendo, yrenbn, yoyeda, siyoub, sisecd, heyacd, kyaflg, torflg FROM f_yoyakusyosai WHERE ynendo = :ynendo AND yrenbn = :yrenbn ORDER BY ynendo, yrenbn, yoyeda
