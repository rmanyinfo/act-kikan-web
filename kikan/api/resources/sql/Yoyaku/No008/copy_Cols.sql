-- 表の列（並び順）。No.16 見積のみ登録の「予約コピー」で、予約番号だけ替えて行を写すのに使う
-- 2026-12-03 古屋さん依頼「見積：No.8「見積作成」・No.16 見積のみ登録（予約の残り）」
SELECT column_name FROM information_schema.columns
WHERE table_schema = current_schema() AND table_name = :t
ORDER BY ordinal_position
