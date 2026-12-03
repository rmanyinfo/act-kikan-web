-- 台帳メモの新規（現行 f_memoDAO.InsertMemo → f_memo_Insert.sql）
-- 2026-12-03 古屋さん依頼「予約の残り No.6・7 台帳メモ」
INSERT INTO f_memo
  ( taiymd, tkbn, sisecd, heyacd, inptim, inpcd, updtim, updcd,
    inpcd1, memosyu1, tantcd1, memo1, inpcd2, memosyu2, tantcd2, memo2, inpcd3, memosyu3, tantcd3, memo3, cmflg )
VALUES
  ( :taiymd, :tkbn, :sisecd, :heyacd, :inptim, :inpcd, :updtim, :updcd,
    :inpcd1, :memosyu1, :tantcd1, :memo1, :inpcd2, :memosyu2, :tantcd2, :memo2, :inpcd3, :memosyu3, :tantcd3, :memo3, :cmflg )
