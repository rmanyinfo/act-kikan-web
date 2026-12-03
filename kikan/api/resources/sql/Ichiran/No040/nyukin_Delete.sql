-- 取消：ダミーの入金の削除（現行 SyunyuKakuteiTorikesi・SiharaiTorikesi。入金番号で消す）
-- 2026-12-04 古屋さん依頼「サポート：No.40 サポートサービス収入確定・支払」
DELETE FROM f_nyukin WHERE nnendo = :nnendo AND nrenbn = :nrenbn
