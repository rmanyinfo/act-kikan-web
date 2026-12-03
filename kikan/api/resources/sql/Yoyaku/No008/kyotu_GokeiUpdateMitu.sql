-- 予約共通の料金の合計（No.16 見積のみ登録：現行 SyosaiDispTouroku の最後の UPDATE。調整額の合計 4 つは書かない）
-- 2026-12-03 古屋さん依頼「見積：No.8「見積作成」・No.16 見積のみ登録（予約の残り）」
UPDATE f_yoyakukyotu SET
  kihonr = :kihonr, skijyr = :skijyr, schokr = :schokr, syosir = :syosir, reir = :reir, bihinr = :bihinr,
  denkir = :denkir, suidor = :suidor, telr = :telr, zatur = :zatur, cyusyar = :cyusyar, penar = :penar,
  gokeir = :gokeir, sftng = :sftng, kftng = :kftng
WHERE ynendo = :ynendo AND yrenbn = :yrenbn
