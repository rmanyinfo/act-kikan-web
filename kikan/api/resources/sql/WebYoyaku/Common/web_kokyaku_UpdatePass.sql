-- 現行 RM0002・CP0002 の makeUpdateSQL('edt', [kokcd, pass], web_kokyaku, kokcd)
UPDATE web_kokyaku SET pass = :pass WHERE kokcd = :kokcd
