-- 確定取消：予約状況のその番号の枠を空にする（現行 ReadYoyakuJyokyoWithInsertTrn → UpdateYoyakuJyokyoTrn。施設 21・部屋 7101）
--   現行は行が無ければ空の行を足してから書くが、確定ではこの枠に書かないので、ある行だけを直す。
-- 2026-12-03 古屋さん依頼「お金：No.24 その他使用料」
UPDATE f_yoyakujyokyo SET
  yoyflg1 = CASE WHEN yoyano1 = :no1 THEN '' ELSE yoyflg1 END, yoyeda1 = CASE WHEN yoyano1 = :no2 THEN 0 ELSE yoyeda1 END, yoyano1 = CASE WHEN yoyano1 = :no3 THEN 0 ELSE yoyano1 END,
  yoyflg2 = CASE WHEN yoyano2 = :no4 THEN '' ELSE yoyflg2 END, yoyeda2 = CASE WHEN yoyano2 = :no5 THEN 0 ELSE yoyeda2 END, yoyano2 = CASE WHEN yoyano2 = :no6 THEN 0 ELSE yoyano2 END,
  yoyflg3 = CASE WHEN yoyano3 = :no7 THEN '' ELSE yoyflg3 END, yoyeda3 = CASE WHEN yoyano3 = :no8 THEN 0 ELSE yoyeda3 END, yoyano3 = CASE WHEN yoyano3 = :no9 THEN 0 ELSE yoyano3 END
 WHERE taiymd = :taiymd AND sisecd = '21' AND heyacd = '7101' AND (yoyano1 = :no10 OR yoyano2 = :no11 OR yoyano3 = :no12)
