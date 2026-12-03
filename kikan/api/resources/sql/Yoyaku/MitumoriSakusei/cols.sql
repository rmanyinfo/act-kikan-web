-- 書く表の列の型（現行は値を文字にして INSERT していたので、型・長さに合わない行は書けなかった。同じ行を書かないために使う）
-- 2026-12-03 古屋さん依頼「見積：No.8「見積作成」・No.16 見積のみ登録（予約の残り）」：見積データの作成（現行 SetMitumoriTable）
SELECT column_name, data_type, character_maximum_length FROM information_schema.columns WHERE table_schema = current_schema() AND table_name = :t ORDER BY ordinal_position
