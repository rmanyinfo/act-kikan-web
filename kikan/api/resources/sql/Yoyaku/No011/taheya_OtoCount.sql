-- 音規制（o_）のうち、備考が「音規制（マスタ自動）」でないものの件数（現行 Resources/f_yoyakujyokyo_ReadKiseiList3.sql）
-- 現行どおり、備考が NULL のものは数えない
-- 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）他部屋規制」
SELECT count(*) AS n FROM (
  SELECT o_kbiko1 AS kbiko FROM f_yoyakujyokyo WHERE o_c_yoyano1 = :y1 AND o_c_yoyeda1 = :e1
  UNION ALL SELECT o_kbiko2 FROM f_yoyakujyokyo WHERE o_c_yoyano2 = :y2 AND o_c_yoyeda2 = :e2
  UNION ALL SELECT o_kbiko3 FROM f_yoyakujyokyo WHERE o_c_yoyano3 = :y3 AND o_c_yoyeda3 = :e3
) a WHERE kbiko <> '音規制（マスタ自動）'
