-- f_seikyu_SyunyuSaiKakutei（再確定分：確定取消を確定済に戻す。現行のリソースをそのまま写した）。2026-12-04 古屋さん依頼「お金：No.30 収入確定」
UPDATE f_yoyakukyotu SET 
  kakflg = 2,
  rewymd = cast(trim(to_char(now(), 'yyyymmdd')) as integer) 
WHERE kakflg = 3 AND endymd = :endymd