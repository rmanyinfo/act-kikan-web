-- 見積履歴（No.16：現行 f_mitumori_Read。見積番号の大きい順）
-- 2026-12-03 古屋さん依頼「見積：No.8「見積作成」・No.16 見積のみ登録（予約の残り）」
SELECT mituno, gokeir, CASE WHEN dayvis = 0 THEN '' ELSE '*' END AS ast
FROM f_mitumori WHERE ynendo = :ynendo AND yrenbn = :yrenbn
ORDER BY mituno DESC
