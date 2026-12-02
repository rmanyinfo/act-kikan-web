-- 所属主室コードのコンボ。現行 zokuSyuCodeGet（主室で貸出の部屋。全施設、部屋コード・施設コード順）
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
SELECT heyacd, heyanm FROM m_heya WHERE syukbn = 0 AND kaskbn = 0 ORDER BY heyacd, sisecd
