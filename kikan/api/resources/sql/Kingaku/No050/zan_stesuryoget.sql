-- zan_stesuryoget（サポートサービス手数料。@SYUYMD）。現行 Act.Kakutei.ZandakaCheck の SQL リソースをそのまま写したもの（'@名前' はバインドにした）。2026-12-04 古屋さん依頼「お金：No.50 残高チェック表」
select COALESCE( sum(ABS(sazukin)), 0 )  as S手数料
FROM f_nyukin
WHERE kakflg = '2' AND 
      sazukin < 0 AND
      kakymd = :syuymd