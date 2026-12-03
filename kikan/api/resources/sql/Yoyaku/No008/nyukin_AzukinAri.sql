-- 預り金ボタン（現行 chkAzuzan の f_nyukin_Azukin_Read：顧客の一番新しい入金が預り金（区分 1〜4）なら 1 行）
-- 2026-12-03 古屋さん依頼「施設予約（No.8）区切り1（表示）」
SELECT 1 AS ari FROM (
  SELECT f_nyukin.* FROM f_nyukin
  LEFT JOIN f_yoyakukyotu ON f_nyukin.snendo = f_yoyakukyotu.ynendo AND f_nyukin.srenbn = f_yoyakukyotu.yrenbn
  WHERE f_yoyakukyotu.kokcd = :kokcd
  ORDER BY nnendo DESC, nrenbn DESC LIMIT 1
) AS n1
WHERE n1.azukbn = '1' OR n1.azukbn = '2' OR n1.azukbn = '3' OR n1.azukbn = '4'