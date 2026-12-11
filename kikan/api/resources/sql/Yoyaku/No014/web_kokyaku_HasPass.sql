-- No.14 顧客登録：Web予約の会員（web_kokyaku）に WEB申込パスワードが入っているか（中身は読まない。有り無しだけ）
--   現行は pass を読んで復号し、空でないかを見ていた（空のパスワードは暗号にしても空）
-- 2026-12-11 太田さん回答（確認事項 No.19「Web基幹で設定できるように。設定済みのときは隠したまま」）
SELECT (COALESCE(pass, '') <> '') AS has_pass FROM web_kokyaku WHERE kokcd = :kokcd
