-- 予約状況をキャン中（1）・キャン中取消（0）にする（現行 SetCancel）
-- 2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」（現行 ResUpdateProc の Form1.vb）
UPDATE f_yoyakujyokyo
   SET canc1 = CASE WHEN :t1 = 1 THEN :kbn ELSE canc1 END,
       canc2 = CASE WHEN :t2 = 1 THEN :kbn ELSE canc2 END,
       canc3 = CASE WHEN :t3 = 1 THEN :kbn ELSE canc3 END
 WHERE sisecd = :sisecd AND heyacd = :heyacd AND taiymd = :taiymd
