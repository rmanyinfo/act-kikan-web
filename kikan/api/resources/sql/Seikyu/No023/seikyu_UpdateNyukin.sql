-- 請求の入金済額・入金状態（現行 f_seikyuDAO.UpdateSeikyuTrn のうち入金で変わる列）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り3（入金・取消入金）」
UPDATE f_seikyu SET sisetn = :sisetn, syosin = :syosin, bihinn = :bihinn, rein = :rein, sonotn = :sonotn, ssrn = :ssrn,
  gokein = :gokein, nyusta = :nyusta, rewymd = :rewymd
WHERE snendo = :snendo AND srenbn = :srenbn AND seieda = :seieda
