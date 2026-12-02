-- セット内訳の削除（現行 bihinUchiwakeMstWrite）
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
DELETE FROM m_bihinsetuchiwake WHERE setsyu = :setsyu AND setdai = :setdai AND setchu = :setchu AND setsyo = :setsyo AND setkik = :setkik AND setsis = :setsis AND sethey = :sethey AND redno = :redno
