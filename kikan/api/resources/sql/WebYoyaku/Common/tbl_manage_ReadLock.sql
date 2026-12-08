-- 現行 LI0001/default.php・logout.php：ログインの受付を止めているか（1行でもあれば止めている）
SELECT * FROM tbl_manage WHERE islocklogin = true
