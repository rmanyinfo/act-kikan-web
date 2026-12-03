-- 部屋（時間区分の切替と＊部屋の判定に使う列）
-- 2026-12-02 古屋さん依頼「料金計算の共通部分」
-- 2026-12-03 No.11 予約詳細の表示で主室区分（syukbn）・外線区分（gaikbn）も使うので足した
SELECT sisecd, heyacd, heyanm, syukbn, gaikbn, timkbn, timkbn2, timkbn3, timkbn4, btekib2, btekib3, btekib4 FROM m_heya WHERE sisecd = :sisecd AND heyacd = :heyacd
