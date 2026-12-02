-- セット内訳をまとめて削除（現行 bihinDelete。セット備品を消すとき）
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
DELETE FROM m_bihinsetuchiwake WHERE setsyu = :syosyb AND setdai = :daibun AND setchu = :chubun AND setsyo = :syobun AND setkik = :kikacd AND setsis = :hsiscd AND sethey = :hheycd
