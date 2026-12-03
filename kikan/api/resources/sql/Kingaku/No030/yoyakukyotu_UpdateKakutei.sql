-- f_yoyakukyotu_UpdateKakutei（収入チェック表のあと処理中にする。現行のリソースをそのまま写した）。2026-12-04 古屋さん依頼「お金：No.30 収入確定」
UPDATE f_yoyakukyotu SET 
  kakflg = 1,
  rewymd = cast(trim(to_char(now(), 'yyyymmdd')) as integer) 
WHERE kakflg <> 2 AND ynendo = :ynendo AND yrenbn = :yrenbn
