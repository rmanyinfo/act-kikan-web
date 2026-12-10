-- No.21 直前割引予約管理：ログイン（現行 LoginForm.vb の CheckLogin。tbl_manage の ID とパスワードが両方合う行があるか）
--   現行は入力をそのまま文字でつないでいた。ここはバインドで渡す（大文字・小文字は区別する：現行と同じ）
-- 2026-12-10 ふるやさん「そっちでできるものはやって」（No.21 を Web管理へ移す）
SELECT mid FROM tbl_manage WHERE mid = :mid AND pass = :pass
