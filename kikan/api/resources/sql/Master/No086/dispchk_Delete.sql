-- 編集中の解除（1件）。現行 dispchk の deleteData（clsDbs.deleteData で "yoybn = '番号'" を文字列で作っていた）
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
DELETE FROM f_dispchk WHERE yoybn = :yoybn
