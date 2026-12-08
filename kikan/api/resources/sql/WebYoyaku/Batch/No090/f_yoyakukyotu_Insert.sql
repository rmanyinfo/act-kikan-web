-- 予約共通を足す（現行 AddYoyakuKyotu。段階 1・Web フラグ 1）
-- 2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」（現行 ResUpdateProc の Form1.vb）
INSERT INTO f_yoyakukyotu(ynendo, yrenbn, maxeda, staymd, endymd, dankai, kokcd, yoyakb, entymd, wentymd, wenthms, webflg, saiji, tantcd1)
VALUES(:ynendo, :yrenbn, :maxeda, :staymd, :endymd, '1', :kokcd, :yoyakb, :entymd, :wentymd, :wenthms, 1, 0, 0)
