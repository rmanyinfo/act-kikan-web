-- セット内訳の追加（現行 bihinUchiwakeMstWrite）
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
INSERT INTO m_bihinsetuchiwake (setsyu, setdai, setchu, setsyo, setkik, setsis, sethey, syosyb, daibun, chubun, syobun, kikacd, hsiscd, hheycd, kosu, redno, entymd, rewymd)
VALUES (:setsyu, :setdai, :setchu, :setsyo, :setkik, :setsis, :sethey, :syosyb, :daibun, :chubun, :syobun, :kikacd, :hsiscd, :hheycd, :kosu, :redno, :entymd, :rewymd)
