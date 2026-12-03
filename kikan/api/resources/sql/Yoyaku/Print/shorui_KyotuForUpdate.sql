-- 帳票を出したあとに書く前の予約共通（段階・確認書年月日・許可番号）。現行は画面に読んだ値（mdtYoyakuKyotuBF）を使っていた
-- 2026-12-03 古屋さん依頼「No.8・No.11 区切り6（帳票）」
SELECT ynendo, yrenbn, dankai, jigyob, sinseb, kyokab, chgkyb, kyokno, kypymd, kysymd FROM f_yoyakukyotu WHERE ynendo = :yn AND yrenbn = :yr FOR UPDATE
