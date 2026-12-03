-- 予約状況（その日・施設の全部の部屋。現行 f_yoyakujyokyoDAO.ReadYoyakuJyokyoList）
-- 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）諸室」
SELECT * FROM f_yoyakujyokyo WHERE taiymd = :taiymd AND sisecd = :sisecd ORDER BY heyacd
