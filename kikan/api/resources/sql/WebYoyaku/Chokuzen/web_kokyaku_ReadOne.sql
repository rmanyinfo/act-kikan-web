-- No.21 直前割引予約管理：顧客更新の前に、今の値を読む
--   変えていない欄は確かめない（現行も直した欄だけ確かめていた）。パスワードを変えていなければ、今の値（暗号）のまま書く
SELECT kokcd, kokkj, kokkn, mail1_1, daitel, pass FROM web_kokyaku WHERE kokcd = :kokcd
