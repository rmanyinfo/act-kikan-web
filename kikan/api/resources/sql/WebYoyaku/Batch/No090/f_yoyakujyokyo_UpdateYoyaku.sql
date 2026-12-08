-- 予約状況に予約番号・枝番・「*」を書く（現行 UpdateYoyakujyokyo）
-- 現行は午前・午後・夜で 3 本の UPDATE を出していた。Web版は 1 本にし、書く時間帯を :t1〜:t3（1＝書く）で選ぶ
-- 2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」（現行 ResUpdateProc の Form1.vb）
UPDATE f_yoyakujyokyo
   SET yoyflg1 = CASE WHEN :t1 = 1 THEN '*' ELSE yoyflg1 END,
       yoyano1 = CASE WHEN :t1 = 1 THEN :yoyano ELSE yoyano1 END,
       yoyeda1 = CASE WHEN :t1 = 1 THEN :yoyeda ELSE yoyeda1 END,
       yoyflg2 = CASE WHEN :t2 = 1 THEN '*' ELSE yoyflg2 END,
       yoyano2 = CASE WHEN :t2 = 1 THEN :yoyano ELSE yoyano2 END,
       yoyeda2 = CASE WHEN :t2 = 1 THEN :yoyeda ELSE yoyeda2 END,
       yoyflg3 = CASE WHEN :t3 = 1 THEN '*' ELSE yoyflg3 END,
       yoyano3 = CASE WHEN :t3 = 1 THEN :yoyano ELSE yoyano3 END,
       yoyeda3 = CASE WHEN :t3 = 1 THEN :yoyeda ELSE yoyeda3 END
 WHERE taiymd = :taiymd AND sisecd = :sisecd AND heyacd = :heyacd
