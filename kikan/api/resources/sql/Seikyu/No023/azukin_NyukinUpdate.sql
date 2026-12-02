-- 預り金の入金の更新（現行 UpdateNyukin、f_nyukin_Update.sql。全部の列を書き直す）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り4（預り金）」
UPDATE f_nyukin SET snendo = :snendo, srenbn = :srenbn, seieda = :seieda, nyukbn = :nyukbn, nyuho = :nyuho, nyukoz = :nyukoz, nyuymd = :nyuymd,
  siskin = :siskin, syokin = :syokin, bihkin = :bihkin, reikin = :reikin, denkin = :denkin, takin = :takin, azukin = :azukin, gokkin = :gokkin, zandak = :zandak,
  ryosyu = :ryosyu, ryono = :ryono, ryoeda = :ryoeda, kincd = :kincd, kinnm = :kinnm, sitecd = :sitecd, sitenm = :sitenm, kousyb = :kousyb, kouno = :kouno, koukn = :koukn,
  syorib = :syorib, kakflg = :kakflg, kakymd = :kakymd, keiflg = :keiflg, keijob = :keijob, kanmeb = :kanmeb, rewymd = :rewymd, entymd = :entymd,
  henkbn = :henkbn, biko = :biko, chukbn = :chukbn, chuymd = :chuymd, chutim = :chutim, zei = :zei, sazukin = :sazukin, azukbn = :azukbn,
  torkbn = :torkbn, jyoyano = :jyoyano, syozei = :syozei
WHERE nnendo = :nnendo AND nrenbn = :nrenbn
