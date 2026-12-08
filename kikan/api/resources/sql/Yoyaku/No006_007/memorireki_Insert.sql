-- 台帳メモの履歴（現行 f_memorirekiDAO.InsertMemoRireki → f_memorireki_Insert.sql）
-- 2026-12-03 古屋さん依頼「予約の残り No.6・7 台帳メモ」
INSERT INTO f_memorireki
  ( taiymd, tkbn, sisecd, heyacd, chgymdhms, tantcd1, memo1, cmflg, inptim, inpcd, updtim, updcd,
    inpcd1, memosyu1, inpcd2, memosyu2, tantcd2, memo2, inpcd3, memosyu3, tantcd3, memo3 )
VALUES
  ( :taiymd, :tkbn, :sisecd, :heyacd, :chgymdhms, :tantcd1, :memo1, :cmflg, :inptim, :inpcd, :updtim, :updcd,
    :inpcd1, :memosyu1, :inpcd2, :memosyu2, :tantcd2, :memo2, :inpcd3, :memosyu3, :tantcd3, :memo3 )
