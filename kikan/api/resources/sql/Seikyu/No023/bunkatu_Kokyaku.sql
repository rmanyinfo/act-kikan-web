-- 分割先の顧客情報（現行 KokyakuInfoDisp → m_kokyakuDAO.ReadKokyaku）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り5c（請求分割）」
SELECT kokcd, kokpst, addr1, addr2, addr3, addr4, kokkj, kokkn, rentel_1 FROM m_kokyaku WHERE kokcd = :kokcd
