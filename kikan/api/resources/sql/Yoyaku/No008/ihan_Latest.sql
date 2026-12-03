-- アラート（現行 ReadYoyaku・ReadKokyaku：違反の最新の備考）
-- 2026-12-03 古屋さん依頼「施設予約（No.8）区切り1（表示）」
SELECT f_ihan.biko FROM f_ihan LEFT JOIN m_code ON f_ihan.jikocd = m_code.cd AND m_code.cdsyu = 'JIKOCD' WHERE kokcd = :kokcd ORDER BY f_ihan.entymd DESC, renban DESC LIMIT 1
