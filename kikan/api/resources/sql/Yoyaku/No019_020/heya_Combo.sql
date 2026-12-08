-- 部屋のコンボ（現行 m_heyaDAO.ReadHeyaList：施設・貸出区分 0、並びは施設・部屋）
-- 2026-12-03 古屋さん依頼「予約の残り No.19・20 キャンセル待ち」
SELECT heyacd, heyanm FROM m_heya WHERE sisecd = :sisecd AND kaskbn = 0 ORDER BY sisecd, heyacd
