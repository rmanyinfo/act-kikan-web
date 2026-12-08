-- 鍵使用書の「※分割」「※発行済（分割）」を出すかどうか（現行 Resources/Read_seikyuchkBun.sql・Read_seikyuchkSBun.sql）
--   :seisyu に Z（主請求）か S（精算）を入れる。分割（bunkbn = '1'）の請求があるか
-- 2026-12-03 古屋さん依頼「No.8・No.11 区切り6（帳票）」
SELECT
  snendo AS 年度,
  srenbn AS 連番,
  seisyu AS 種別,
  nyusta AS 入金状態
FROM
  f_seikyu
WHERE seisyu = :seisyu AND bunkbn ='1' AND snendo = :snendo AND srenbn = :srenbn
GROUP BY snendo,srenbn,seisyu,nyusta
