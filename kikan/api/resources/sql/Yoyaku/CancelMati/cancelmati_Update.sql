-- キャンセル待ちの訂正（現行 f_cancelmati_Update.sql）
-- 2026-12-03 古屋さん依頼「予約の残り No.19・20 キャンセル待ち」
UPDATE f_cancelmati
SET tantou = :tantou, sisecd = :sisecd, heyacd = :heyacd, siyoub = :siyoub, siyouh1 = :siyouh1, siyouh2 = :siyouh2,
    kokcd = :kokcd, kokkj = :kokkj, renkj = :renkj, rentel = :rentel, biko = :biko
WHERE enttim = :enttim
