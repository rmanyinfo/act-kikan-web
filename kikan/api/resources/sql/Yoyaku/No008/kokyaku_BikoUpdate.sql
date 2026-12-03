-- 顧客の備考（現行 TourokuShori の UPDATE。画面の「顧客備考」）
-- 2026-12-03 古屋さん依頼「No.8 施設予約 区切り4（登録・新規作成）」
UPDATE m_kokyaku SET biko = :biko WHERE kokcd = :kokcd
