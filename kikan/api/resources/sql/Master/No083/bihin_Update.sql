-- 備品共通の更新（現行 bihinWrite の更新）
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
UPDATE m_bihinkyotu SET kikanm = :kikanm, ssicd1 = :ssicd1, zaiko = :zaiko, huzoku = :huzoku, kaskbn = :kaskbn, tanicd = :tanicd, bihkbn = :bihkbn,
  siyou1 = :siyou1, tekib1 = :tekib1, siyou2 = :siyou2, tekib2 = :tekib2, siyou3 = :siyou3, tekib3 = :tekib3, siyou4 = :siyou4, tekib4 = :tekib4,
  bihfki = :bihfki, entymd = :entymd, rewymd = :rewymd
WHERE syosyb = :syosyb AND daibun = :daibun AND chubun = :chubun AND syobun = :syobun AND kikacd = :kikacd AND hsiscd = :hsiscd AND hheycd = :hheycd
