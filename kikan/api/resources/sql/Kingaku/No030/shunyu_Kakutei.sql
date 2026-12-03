-- f_seikyu_SyunyuKakutei（今回確定分。現行のリソースをそのまま写した）。2026-12-04 古屋さん依頼「お金：No.30 収入確定」
UPDATE f_yoyakukyotu SET 
  kakflg = 2,
  rewymd = cast(trim(to_char(now(), 'yyyymmdd')) as integer)
WHERE (kakflg = 0 OR kakflg = 1 ) and (torflg <> 2 or (torflg = 2 and penar <> 0)) AND endymd = :endymd AND 
  NOT (gokeir = 0 AND seiinf != 'S')