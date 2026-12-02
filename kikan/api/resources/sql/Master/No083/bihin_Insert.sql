-- 備品共通の追加（現行 bihinWrite の追加）
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
INSERT INTO m_bihinkyotu (syosyb, daibun, chubun, syobun, kikacd, hsiscd, hheycd, kikanm, ssicd1, zaiko, huzoku, kaskbn, tanicd, bihkbn,
  siyou1, tekib1, siyou2, tekib2, siyou3, tekib3, siyou4, tekib4, bihfki, entymd, rewymd)
VALUES (:syosyb, :daibun, :chubun, :syobun, :kikacd, :hsiscd, :hheycd, :kikanm, :ssicd1, :zaiko, :huzoku, :kaskbn, :tanicd, :bihkbn,
  :siyou1, :tekib1, :siyou2, :tekib2, :siyou3, :tekib3, :siyou4, :tekib4, :bihfki, :entymd, :rewymd)
