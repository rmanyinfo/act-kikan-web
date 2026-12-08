-- 台帳メモの更新（現行 f_memoDAO.UpdateMemo → f_memo_Update.sql。キーは対象日・時間帯・施設・部屋）
-- 2026-12-03 古屋さん依頼「予約の残り No.6・7 台帳メモ」
UPDATE f_memo SET
  inptim = :inptim, inpcd = :inpcd, updtim = :updtim, updcd = :updcd,
  inpcd1 = :inpcd1, memosyu1 = :memosyu1, tantcd1 = :tantcd1, memo1 = :memo1,
  inpcd2 = :inpcd2, memosyu2 = :memosyu2, tantcd2 = :tantcd2, memo2 = :memo2,
  inpcd3 = :inpcd3, memosyu3 = :memosyu3, tantcd3 = :tantcd3, memo3 = :memo3,
  cmflg = :cmflg
WHERE taiymd = :taiymd AND tkbn = :tkbn AND sisecd = :sisecd AND heyacd = :heyacd
