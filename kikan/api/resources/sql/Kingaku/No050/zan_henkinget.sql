-- zan_henkinget（利用料金保留分返金。@KAKYMD・@SEIBAN）。現行 Act.Kakutei.ZandakaCheck の SQL リソースをそのまま写したもの（'@名前' はバインドにした）。2026-12-04 古屋さん依頼「お金：No.50 残高チェック表」
SELECT COALESCE( sum(ABS(azukin)), 0 )  as 料金返金
  FROM f_nyukin
WHERE kakflg = '2' AND 
      azukin < 0 AND 
      nyuymd = :kakymd AND
      Trim(to_char(snendo,'00')) || Trim(to_char(srenbn, '00000')) || '-' || Trim(to_char(seieda, '00')) = :seiban
