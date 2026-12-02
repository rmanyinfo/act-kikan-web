-- 同じ請求種類の請求があるか（現行 f_seikyuDAO.ReadSeikyuList）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り2b（請求書作成）」
SELECT seieda FROM f_seikyu WHERE snendo = :snendo AND srenbn = :srenbn AND seisyu = :seisyu
