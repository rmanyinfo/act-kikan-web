-- キャンセル待ちの登録（現行 f_cancelmati_Insert.sql）
-- 2026-12-03 古屋さん依頼「予約の残り No.19・20 キャンセル待ち」
INSERT INTO f_cancelmati
  (enttim, tantou, ynendo, yrenbn, yoyeda, sisecd, heyacd, siyoub, siyouh1, siyouh2, kokcd, kokkj, renkj, rentel, biko)
VALUES
  (:enttim, :tantou, :ynendo, :yrenbn, :yoyeda, :sisecd, :heyacd, :siyoub, :siyouh1, :siyouh2, :kokcd, :kokkj, :renkj, :rentel, :biko)
