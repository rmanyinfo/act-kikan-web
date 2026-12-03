-- 顧客の音注意（現行 ReadKokyaku の otoflg）
-- 2026-12-03 古屋さん依頼「施設予約（No.8）区切り2（予約詳細 No.11 の表示）」
SELECT otoflg FROM m_kokyaku WHERE kokcd = :kokcd
