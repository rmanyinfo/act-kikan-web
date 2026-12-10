-- No.21 直前割引予約管理：顧客タブの検索（現行 Search_Click）
--   ID・カナ・メールの部分一致（空の欄は条件にしない）。現行は文字をつないでいた。ここはバインドで渡す
--   現行は並びを決めていなかった（DB の並び）。Web版は ID の順にする
SELECT kokcd, kokkj, kokkn, mail1_1, daitel, pass
  FROM web_kokyaku
 WHERE (:id = '' OR kokcd LIKE '%' || :id || '%')
   AND (:kana = '' OR kokkn LIKE '%' || :kana || '%')
   AND (:mail = '' OR mail1_1 LIKE '%' || :mail || '%')
   AND kokcd IS NOT NULL
 ORDER BY kokcd
