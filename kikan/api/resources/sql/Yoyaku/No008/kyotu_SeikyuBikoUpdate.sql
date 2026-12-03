-- 請求備考（現行 btnBIKO_Click の UPDATE f_yoyakukyotu SET seikyubiko。画面の「請求備考」）
-- 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）備考更新」
UPDATE f_yoyakukyotu SET seikyubiko = :biko
WHERE ynendo = :ynendo AND yrenbn = :yrenbn
