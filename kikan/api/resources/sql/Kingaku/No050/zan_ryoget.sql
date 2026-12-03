-- zan_ryoget（利用料金入金。@KAKYMD・@SEIBAN）。現行 Act.Kakutei.ZandakaCheck の SQL リソースをそのまま写したもの（'@名前' はバインドにした）。2026-12-04 古屋さん依頼「お金：No.50 残高チェック表」
SELECT COALESCE( sum(azukin), 0 ) as 料金入金
  FROM f_nyukin
WHERE kakflg = '2' AND 
      azukin > 0 AND 
      kakymd = :kakymd AND
      Trim(to_char(snendo,'00')) || Trim(to_char(srenbn, '00000')) || '-' || Trim(to_char(seieda, '00')) = :seiban
