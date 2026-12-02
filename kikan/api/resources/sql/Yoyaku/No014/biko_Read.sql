-- 登録前の顧客備考チェック（現行 btnComplete_Click：施設予約で顧客備考が書き換えられていないか）
-- 2026-12-02 古屋さん依頼「No.14 顧客登録の残りを作る」
SELECT biko FROM m_kokyaku WHERE kokcd = :kokcd
