-- 部屋（時間区分の切替と＊部屋の判定に使う列）
-- 2026-12-02 古屋さん依頼「料金計算の共通部分」
SELECT sisecd, heyacd, heyanm, timkbn, timkbn2, timkbn3, timkbn4, btekib2, btekib3, btekib4 FROM m_heya WHERE sisecd = :sisecd AND heyacd = :heyacd
