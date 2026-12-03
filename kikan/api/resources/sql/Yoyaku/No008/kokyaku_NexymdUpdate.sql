-- 顧客の次回予約日（現行は顧客を読み、nexymd だけ変えて m_kokyaku_Update で全部の列と違反（f_ihan）を書き戻していた。
-- ほかの列と違反は読んだ値をそのまま書くだけなので、Web版は nexymd だけを書く）
-- 2026-12-03 古屋さん依頼「No.8 施設予約 区切り4（登録・新規作成）」
UPDATE m_kokyaku SET nexymd = :nexymd WHERE kokcd = :kokcd
