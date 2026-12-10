-- No.21 直前割引予約管理：顧客更新（現行 ClientUpdate_Click。直した行だけ。パスワードは暗号にして書く）
UPDATE web_kokyaku
   SET kokkj = :kokkj, kokkn = :kokkn, mail1_1 = :mail1_1, daitel = :daitel, pass = :pass
 WHERE kokcd = :kokcd
