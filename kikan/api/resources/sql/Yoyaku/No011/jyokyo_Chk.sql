-- 取消した予約詳細が、前の規制（o_c_yoyano1〜3）の元として残っているか（現行 EditOff の jyokyo_chk）
-- 2026-12-03 古屋さん依頼「施設予約（No.8）区切り2（予約詳細 No.11 の表示）」
SELECT 1 AS ari FROM f_yoyakujyokyo
WHERE (o_c_yoyano1 = :y1 AND o_c_yoyeda1 = :e1) OR (o_c_yoyano2 = :y2 AND o_c_yoyeda2 = :e2) OR (o_c_yoyano3 = :y3 AND o_c_yoyeda3 = :e3)
LIMIT 1
