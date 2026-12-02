-- 照合用：諸室の予約（現行 FormSubSyoshitu で計算した使用料 siyour）と、元の予約詳細の入力
-- 2026-12-02 古屋さん依頼「料金計算の共通部分」
SELECT f.ynendo, f.yrenbn, f.yoyeda, f.redno, f.syosis, f.syohey, f.statim, f.endtim, f.siyour, f.rewymd,
  s.siyoub, s.nyujou1, s.nyujou2, s.tgenmri
FROM f_syoshituyoyaku f
INNER JOIN f_yoyakusyosai s ON s.ynendo = f.ynendo AND s.yrenbn = f.yrenbn AND s.yoyeda = f.yoyeda
WHERE f.rewymd BETWEEN :from AND :to AND s.torflg <> 2
ORDER BY f.ynendo, f.yrenbn, f.yoyeda, f.redno
