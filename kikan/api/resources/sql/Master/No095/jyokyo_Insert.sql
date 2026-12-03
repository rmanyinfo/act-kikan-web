-- No.95 予約状況作成処理：期間の日 × 施設・部屋の、予約状況の空の行を足す（もうある行は足さない）
-- 現行は 1 日・1 部屋ずつ INSERT ... SELECT ... WHERE NOT EXISTS。同じ結果になるよう 1 本にまとめた
-- 施設・部屋は現行のプログラムに書いてある 154 組（呼ぶ側で配列にして渡す）
INSERT INTO f_yoyakujyokyo (taiymd, sisecd, heyacd)
SELECT d.taiymd, p.sisecd, p.heyacd
  FROM (SELECT CAST(TO_CHAR(g, 'YYYYMMDD') AS integer) AS taiymd
          FROM generate_series(CAST(:sta AS date), CAST(:end AS date), interval '1 day') AS g) AS d
 CROSS JOIN (SELECT DISTINCT s AS sisecd, h AS heyacd
               FROM unnest(CAST(:sise AS varchar[]), CAST(:heya AS varchar[])) AS u(s, h)) AS p
 WHERE NOT EXISTS (SELECT 1 FROM f_yoyakujyokyo j
                    WHERE j.taiymd = d.taiymd AND j.sisecd = p.sisecd AND j.heyacd = p.heyacd)
