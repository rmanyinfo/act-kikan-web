-- セット内訳の更新（現行 bihinUchiwakeMstWrite）
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
UPDATE m_bihinsetuchiwake SET syosyb = :syosyb, daibun = :daibun, chubun = :chubun, syobun = :syobun, kikacd = :kikacd, hsiscd = :hsiscd, hheycd = :hheycd, kosu = :kosu, entymd = :entymd, rewymd = :rewymd
WHERE setsyu = :setsyu AND setdai = :setdai AND setchu = :setchu AND setsyo = :setsyo AND setkik = :setkik AND setsis = :setsis AND sethey = :sethey AND redno = :redno
