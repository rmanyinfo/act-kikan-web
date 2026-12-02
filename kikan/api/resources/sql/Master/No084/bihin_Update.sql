-- 備品共通の更新（現行 addup_Bihinkyotu）。大・中・小分類が同じ行をすべて更新する
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
UPDATE m_bihinkyotu SET tanicd = :tanicd, siyou1 = :siyou1, tekib1 = :tekib1, tsiyou1 = :tsiyou1, ttekib1 = :ttekib1, siyou2 = :siyou2, tekib2 = :tekib2, tsiyou2 = :tsiyou2, ttekib2 = :ttekib2,
  siyou3 = :siyou3, tekib3 = :tekib3, tsiyou3 = :tsiyou3, ttekib3 = :ttekib3, siyou4 = :siyou4, tekib4 = :tekib4, tsiyou4 = :tsiyou4, ttekib4 = :ttekib4,
  bihkbn = :bihkbn, bihfki = :bihfki, kaskbn = :kaskbn, huzoku = :huzoku, tkigyo = :tkigyo, tkifax = :tkifax,
  mousim = :mousim, mousimo = :mousimo, oline = :oline, hensim = :hensim, hensimo = :hensimo, entymd = :entymd, rewymd = :rewymd
WHERE daibun = :daibun AND chubun = :chubun AND syobun = :syobun
