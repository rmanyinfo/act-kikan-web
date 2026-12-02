-- セット内訳（現行 frmUchiwake.bihinUchiwakeMstRead）。名称も付ける
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
SELECT u.*, h.heyanm FROM m_bihinsetuchiwake AS u LEFT JOIN m_heya AS h ON h.sisecd = u.hsiscd AND h.heyacd = u.hheycd
WHERE setsyu = :setsyu AND setdai = :setdai AND setchu = :setchu AND setsyo = :setsyo AND setkik = :setkik AND setsis = :setsis AND sethey = :sethey
ORDER BY redno
