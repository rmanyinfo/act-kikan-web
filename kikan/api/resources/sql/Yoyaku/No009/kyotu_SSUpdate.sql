-- No.9 サポートサービス入力：予約共通のサポート料と合計（現行 yoyakuUpdate。2025-06-05 の合計の式のまま）
-- 2026-12-03 古屋さん依頼「予約の残り No.9 サポートサービス入力」
UPDATE f_yoyakukyotu
   SET ssryo = :ssryo, sgokeir = :sgokeir, stesryo = :stesryo,
       gokeir = skijyr + schokr + bihinr + syosir + reir + denkir + suidor + telr + penar + zatur + cyusyar + reihosei - warikin + :ssryo2
 WHERE ynendo = :ynendo AND yrenbn = :yrenbn
