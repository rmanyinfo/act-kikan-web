-- 請求明細の備考の更新（現行 FuncSeikyuMeisaiBikoUpdate → f_seikyumeisai_update。変えるのは備考だけ）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り5（帳票）」
UPDATE f_seikyumeisai SET biko = :biko WHERE snendo = :snendo AND srenbn = :srenbn AND seieda = :seieda AND recno = :recno
