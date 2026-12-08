-- 現行 DC0003：管理者向けメールの住所・代表者名（daikj）・連絡者名（renkj_1）（基幹 DB。読むだけ）
SELECT * FROM m_kokyaku WHERE kokcd = :kokcd
