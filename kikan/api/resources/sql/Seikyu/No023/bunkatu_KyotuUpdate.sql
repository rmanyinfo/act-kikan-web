-- 予約共通の更新（現行 FuncBunkatuDataWrite：請求分割 = 1、請求最大枝番、最終更新日）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り5c（請求分割）」
UPDATE f_yoyakukyotu SET seibun = 1, seieda = :seieda, rewymd = :rewymd WHERE ynendo = :ynendo AND yrenbn = :yrenbn
