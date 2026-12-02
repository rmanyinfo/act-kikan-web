-- 顧客名（現行 m_kokyakuDAO.ReadKokyaku の kokkj）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り4（預り金）」
SELECT kokkj FROM m_kokyaku WHERE kokcd = :kokcd
