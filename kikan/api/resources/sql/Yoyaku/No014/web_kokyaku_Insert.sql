-- No.14 顧客登録：WEB申込パスワードを入力したとき、会員がなければ足す（現行 btnComplete_Click の INSERT INTO web_kokyaku と同じ列）
-- 2026-12-11 太田さん回答（確認事項 No.19）
INSERT INTO web_kokyaku (kokcd, kokkj, kokkn, mail1_1, daitel, pass) VALUES (:kokcd, :kokkj, :kokkn, :mail1_1, :daitel, :pass)
