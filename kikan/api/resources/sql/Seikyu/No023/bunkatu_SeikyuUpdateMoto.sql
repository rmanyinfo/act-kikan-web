-- 分割元（分割1）の請求の更新（現行 UpdateSeikyuTrn。分割で変わる列だけ。今回分割先請求額は足す）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り5c（請求分割）」
UPDATE f_seikyu
SET kijuns = :kijuns, chokas = :chokas, syosis = :syosis, syoencho = :syoencho, bihins = :bihins, reis = :reis,
    cyusyar = :cyusyar, sonots = :sonots, ssryo = :ssryo, mchosgk = :mchosgk, kchosgk = :kchosgk, gokeis = :gokeis,
    bunsei = bunsei + :bunsei, bngrp = 1, rewymd = :rewymd
WHERE snendo = :snendo AND srenbn = :srenbn AND seieda = :seieda
