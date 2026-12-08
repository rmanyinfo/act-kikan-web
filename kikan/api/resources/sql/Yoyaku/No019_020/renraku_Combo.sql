-- 顧客の連絡者（現行 f_tanto_RenRComboInit.sql。並びは no）
-- 2026-12-03 古屋さん依頼「予約の残り No.19・20 キャンセル待ち」
SELECT
  f_tanto.no AS no,
  f_tanto.renkj AS 担当者名,
  f_tanto.rentel AS tel
FROM
  f_tanto
WHERE
  f_tanto.kokcd = :kokcd
ORDER BY no
