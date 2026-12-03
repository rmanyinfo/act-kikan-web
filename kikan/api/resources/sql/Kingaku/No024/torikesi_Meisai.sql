-- 確定取消：請求明細の削除（現行 SonotaKakuteiTorikesi）
-- 2026-12-03 古屋さん依頼「お金：No.24 その他使用料」
DELETE FROM f_seikyumeisai WHERE snendo = :snendo AND srenbn = :srenbn
