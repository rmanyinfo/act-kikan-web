-- 部屋マスタの一覧（施設ごと）。現行 clsMaster.heyaMstRead（SELECT * FROM m_heya WHERE sisecd = '…' ORDER BY heyacd）
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
SELECT * FROM m_heya WHERE sisecd = :sisecd ORDER BY heyacd
