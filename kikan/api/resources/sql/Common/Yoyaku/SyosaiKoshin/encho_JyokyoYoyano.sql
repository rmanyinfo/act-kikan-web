-- 現行 f_yoyakusyosaiDAO.Yoyakujyokyo_Update2／Update4（＊部屋の前後延長の印）の SQL。現行は値を文字で埋め込んでいたが、Web版はバインドで渡す
-- 「X.buncd01 = 値 or … or X.buncd30 = 値」は「値 IN (X.buncd01, …, X.buncd30)」と同じ結果なのでまとめた
-- 2026-12-03 古屋さん依頼「No.11 予約詳細 区切り3（登録・取消）」
-- Update4 の2本目：その部屋の予約状況のうち、この予約の時間帯で延長の印があるもの（列の名前は1本目の SELECT のもの）
SELECT yoyano1 AS y1, men1 AS m1, aen1 AS a1, 0 AS y2, 0 AS m2, 0 AS a2, 0 AS y3, 0 AS m3, 0 AS a3
FROM f_yoyakujyokyo
WHERE taiymd = :taiymd1 AND sisecd = :sisecd1 AND heyacd = :eheyacd1 AND yoyano1 = :yoyano1 AND (men1 = 1 OR aen1 = 1)
UNION ALL
SELECT 0 AS y1, 0 AS m1, 0 AS a1, yoyano2 AS y2, men2 AS m3, aen2 AS a2, 0 AS y3, 0 AS m3, 0 AS a3
FROM f_yoyakujyokyo
WHERE taiymd = :taiymd2 AND sisecd = :sisecd2 AND heyacd = :eheyacd2 AND yoyano2 = :yoyano2 AND (men2 = 1 OR aen2 = 1)
UNION ALL
SELECT 0 AS y1, 0 AS m1, 0 AS a1, 0 AS y2, 0 AS m2, 0 AS a2, yoyano3 AS y3, men3 AS m3, aen3 AS a3
FROM f_yoyakujyokyo
WHERE taiymd = :taiymd3 AND sisecd = :sisecd3 AND heyacd = :eheyacd3 AND yoyano3 = :yoyano3 AND (men3 = 1 OR aen3 = 1)
