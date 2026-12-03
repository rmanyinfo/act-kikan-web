-- 予約共通の料金の合計（現行 SyosaiDispTouroku の最後の UPDATE。文字でつないでいたのをバインドに）
-- 2026-12-03 古屋さん依頼「No.8 施設予約 区切り4（登録・新規作成）」
UPDATE f_yoyakukyotu SET
  kihonr = :kihonr, skijyr = :skijyr, schokr = :schokr, syosir = :syosir, reir = :reir, bihinr = :bihinr,
  denkir = :denkir, suidor = :suidor, telr = :telr, zatur = :zatur, cyusyar = :cyusyar, penar = :penar,
  gokeir = :gokeir, sftng = :sftng, kftng = :kftng,
  sschosgk = :sschosgk, syochosgk = :syochosgk, bichosgk = :bichosgk, zachosgk = :zachosgk
WHERE ynendo = :ynendo AND yrenbn = :yrenbn
