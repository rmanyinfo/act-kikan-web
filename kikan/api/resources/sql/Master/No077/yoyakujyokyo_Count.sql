-- 予約状況の件数（追加の前後で比べて「N件情報を追加しました」）。現行 ResUpdateProc
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
SELECT COUNT(*) AS cnt FROM f_yoyakujyokyo
