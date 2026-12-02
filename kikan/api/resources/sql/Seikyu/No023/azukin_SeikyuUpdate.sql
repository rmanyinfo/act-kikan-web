-- 預り金の請求の更新（現行 UpdateSeikyu・UpdateSeikyuTrn。変えるのは入金の内訳・預り金残高・合計入金額・入金状態だけで、ほかは読んだ値のまま）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り4（預り金）」
UPDATE f_seikyu SET sisetn = 0, syosin = 0, bihinn = 0, rein = 0, sonotn = 0, azuzan = :azuzan, gokein = :gokein, nyusta = :nyusta
WHERE snendo = :snendo AND srenbn = :srenbn AND seieda = :seieda
