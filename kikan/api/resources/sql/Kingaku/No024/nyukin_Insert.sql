-- 写し元：resources/sql/Seikyu/No023/nyukin_Insert.sql（No.24 その他使用料の確定・駐車場の登録で使う。2026-12-03 古屋さん依頼「お金：No.24 その他使用料」）
-- 入金の追加（現行 f_nyukin_Insert.sql）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り3（入金・取消入金）」
INSERT INTO f_nyukin (
  nnendo, nrenbn, snendo, srenbn, seieda, nyukbn, nyuho, nyukoz, nyuymd, siskin, syokin, bihkin, reikin, denkin, takin, azukin,
  gokkin, zandak, ryosyu, ryono, ryoeda, kincd, kinnm, sitecd, sitenm, kousyb, kouno, koukn, syorib, kakflg, kakymd, keiflg, keijob,
  kanmeb, rewymd, entymd, henkbn, biko, chukbn, chuymd, chutim, seikbn, zei, sazukin, azukbn, torkbn, jyoyano, syozei)
VALUES (
  :nnendo, :nrenbn, :snendo, :srenbn, :seieda, :nyukbn, :nyuho, :nyukoz, :nyuymd, :siskin, :syokin, :bihkin, :reikin, :denkin, :takin, :azukin,
  :gokkin, :zandak, :ryosyu, :ryono, :ryoeda, :kincd, :kinnm, :sitecd, :sitenm, :kousyb, :kouno, :koukn, :syorib, :kakflg, :kakymd, :keiflg, :keijob,
  :kanmeb, :rewymd, :entymd, :henkbn, :biko, :chukbn, :chuymd, :chutim, :seikbn, :zei, :sazukin, :azukbn, :torkbn, :jyoyano, :syozei)
