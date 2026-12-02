-- 顧客の読込。現行 Act.DBAccess m_kokyaku_Read.sql（SELECT * FROM m_kokyaku WHERE kokcd = @kokcd）
-- Web版の詳細表示で使う列だけを読む（旧 renkj_1〜5 などは 20241022 から使っていない）
-- 2026-12-02 古屋さん依頼「顧客（登録・照会）を作る」
SELECT
  gyocd, kokcd, kokkj, kokkn, kokrya, kokpst, addr1, addr2, addr3, addr4,
  daikj, daikn, daiyak, daikin, daitel, daifax,
  genmcd, genmri, biko, entymd, rewtmd, endymd, nexymd, delflg, sftnflg,
  ryucd, tantcd, otoflg, syuflg,
  kincd, kinnm, sitecd, sitenm, kousyb, kouno, koukn
FROM m_kokyaku
WHERE kokcd = :kokcd
