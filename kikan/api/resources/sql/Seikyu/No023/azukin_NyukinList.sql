-- 預り金の入金（現行 FuncF_NYUKIN_Read：請求番号の入金を入金番号の順）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り4（預り金）」
SELECT * FROM f_nyukin WHERE snendo = :snendo AND srenbn = :srenbn AND seieda = :seieda ORDER BY nnendo, nrenbn
