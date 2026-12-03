-- 他部屋規制の件数（現行 Load の f_yoyakujyokyo_ReadKiseiList と ReadKiseiList2）
--   n1：この予約詳細が規制の元になっている予約状況（c_yoyano1〜3・o_c_yoyano1〜3 のどれか）の件数
--   n2：そのうち、規制区分が 1 でなく、備考が「音規制（マスタ自動）」でないもの（現行どおり、NULL は数えない）
-- 2026-12-03 古屋さん依頼「施設予約（No.8）区切り2（予約詳細 No.11 の表示）」
SELECT count(*) AS n1, count(*) FILTER (WHERE kisei <> '1' AND kbiko <> '音規制（マスタ自動）') AS n2 FROM (
  SELECT kisei1 AS kisei, kbiko1 AS kbiko FROM f_yoyakujyokyo WHERE c_yoyano1 = :y1 AND c_yoyeda1 = :e1
  UNION ALL SELECT kisei2, kbiko2 FROM f_yoyakujyokyo WHERE c_yoyano2 = :y2 AND c_yoyeda2 = :e2
  UNION ALL SELECT kisei3, kbiko3 FROM f_yoyakujyokyo WHERE c_yoyano3 = :y3 AND c_yoyeda3 = :e3
  UNION ALL SELECT o_kisei1, o_kbiko1 FROM f_yoyakujyokyo WHERE o_c_yoyano1 = :y4 AND o_c_yoyeda1 = :e4
  UNION ALL SELECT o_kisei2, o_kbiko2 FROM f_yoyakujyokyo WHERE o_c_yoyano2 = :y5 AND o_c_yoyeda2 = :e5
  UNION ALL SELECT o_kisei3, o_kbiko3 FROM f_yoyakujyokyo WHERE o_c_yoyano3 = :y6 AND o_c_yoyeda3 = :e6
) a
