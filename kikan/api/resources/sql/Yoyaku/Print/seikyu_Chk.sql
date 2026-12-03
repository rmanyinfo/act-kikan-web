-- 鍵使用書の入金状態・精算の請求状態を決めるための請求（現行 Resources/Read_seikyuchkZ.sql・Read_seikyuchkS.sql）
--   :seisyu に Z（主請求）か S（精算）を入れる。入金状態ごとに、入金済・入金未の合計
-- 2026-12-03 古屋さん依頼「No.8・No.11 区切り6（帳票）」
SELECT
  snendo AS 年度,
  srenbn AS 連番,
  seisyu AS 種別,
  nyusta AS 入金状態,
  sum(gokeis) AS 入金済,
  sum(gokein) AS 入金未
FROM
  f_seikyu
WHERE seisyu = :seisyu AND snendo = :snendo AND srenbn = :srenbn
GROUP BY snendo,srenbn,seisyu,nyusta
