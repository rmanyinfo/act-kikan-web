-- No.9 サポートサービス入力：顧客の読込（現行 ReadKokyaku：m_kokyakuDAO.ReadKokyaku のうち使う列）
-- 2026-12-03 古屋さん依頼「予約の残り No.9 サポートサービス入力」
SELECT kokkj, kokkn, daikj, daikn, kokpst, addr1, addr2, addr3, addr4, rentel_1, renfax_1, renkei_1, mail1_1, gyocd
  FROM m_kokyaku WHERE kokcd = :kokcd
