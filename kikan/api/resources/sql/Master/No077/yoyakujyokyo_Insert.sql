-- 予約状況の空の行を作る（なければ）。現行 AddYoyakujyokyo
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
INSERT INTO f_yoyakujyokyo (taiymd, sisecd, heyacd)
SELECT :taiymd, :sisecd, :heyacd
WHERE NOT EXISTS (SELECT * FROM f_yoyakujyokyo WHERE taiymd = :taiymd2 AND sisecd = :sisecd2 AND heyacd = :heyacd2)
