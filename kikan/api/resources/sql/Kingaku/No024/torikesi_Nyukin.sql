-- 確定取消：入金の削除（現行 SonotaKakuteiTorikesi）
-- 2026-12-03 古屋さん依頼「お金：No.24 その他使用料」
DELETE FROM f_nyukin WHERE snendo = :snendo AND srenbn = :srenbn
