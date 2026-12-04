-- 新規予約のダミー顧客（現行 frmYoyakuAddNew の FuncDummyKokyakuInfoGet → m_kokyakuDAO.ReadKokyaku("999999")）。予約共通に入れる列だけ
-- 2026-12-04 古屋さん依頼「台帳も作って」（区切り3：新規予約）
SELECT gyocd, kokcd, kokkj, kokkn, kokpst, addr1, addr2, addr3, addr4 FROM m_kokyaku WHERE kokcd = :kokcd
