-- zan_tkget（提携企業のサポートサービス精算。@SIHYMD・@WORD）。現行 Act.Kakutei.ZandakaCheck の SQL リソースをそのまま写したもの（'@名前' はバインドにした）。2026-12-04 古屋さん依頼「お金：No.50 残高チェック表」
select COALESCE( sum(f_supports.servgk), 0 )  as S精算
FROM f_supports
LEFT JOIN m_code ON 
  m_code.cdsyu = 'TKIGYO' AND
  m_code.cd = f_supports.tkigyo
WHERE f_supports.sihaymd = :sihymd AND
   m_code.eisukn = :word AND
   f_supports.torflg = 0
