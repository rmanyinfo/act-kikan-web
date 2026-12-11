-- No.14 顧客登録：WEB申込パスワードを入力したとき、会員があれば書き直す（現行 btnComplete_Click の UPDATE web_kokyaku と同じ列）
-- 2026-12-11 太田さん回答（確認事項 No.19）
UPDATE web_kokyaku SET kokkj = :kokkj, kokkn = :kokkn, mail1_1 = :mail1_1, daitel = :daitel, pass = :pass WHERE kokcd = :kokcd
