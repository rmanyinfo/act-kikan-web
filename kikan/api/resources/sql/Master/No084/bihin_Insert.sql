-- 備品共通の新規登録（現行 addup_Bihinkyotu）
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
INSERT INTO m_bihinkyotu (tanicd, siyou1, tekib1, tsiyou1, ttekib1, siyou2, tekib2, tsiyou2, ttekib2, siyou3, tekib3, tsiyou3, ttekib3, siyou4, tekib4, tsiyou4, ttekib4,
  bihkbn, bihfki, kaskbn, huzoku, tkigyo, tkifax, mousim, mousimo, oline, hensim, hensimo, entymd, rewymd,
  daibun, chubun, syobun, syosyb, kikacd, hsiscd, hheycd, ssicd1, zaiko)
VALUES (:tanicd, :siyou1, :tekib1, :tsiyou1, :ttekib1, :siyou2, :tekib2, :tsiyou2, :ttekib2, :siyou3, :tekib3, :tsiyou3, :ttekib3, :siyou4, :tekib4, :tsiyou4, :ttekib4,
  :bihkbn, :bihfki, :kaskbn, :huzoku, :tkigyo, :tkifax, :mousim, :mousimo, :oline, :hensim, :hensimo, :entymd, :rewymd,
  :daibun, :chubun, :syobun, :syosyb, 1, '99', '9999', '99', 999999)
