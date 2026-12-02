-- 予約の入金の合計（現行 SumNyukinZ.sql を「請求番号 = 予約番号7桁」で絞ったもの。3割・7割・全額・精算の請求の入金）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り5（帳票）」
SELECT COALESCE(sum(f_nyukin.gokkin), 0) AS gokei
FROM f_seikyu
LEFT JOIN f_nyukin ON f_seikyu.snendo = f_nyukin.snendo AND f_seikyu.srenbn = f_nyukin.srenbn AND f_seikyu.seieda = f_nyukin.seieda
WHERE (f_seikyu.seisyu = '3' or f_seikyu.seisyu = '7' or f_seikyu.seisyu = 'Z' or f_seikyu.seisyu = 'S')
  AND f_nyukin.snendo = :snendo AND f_nyukin.srenbn = :srenbn
