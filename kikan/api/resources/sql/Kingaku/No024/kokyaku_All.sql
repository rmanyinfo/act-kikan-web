-- 顧客（駐車場：現行 f_kokyaku_Allselect.sql。文字を埋め込んでいたのをバインドに）
-- 2026-12-03 古屋さん依頼「お金：No.24 その他使用料」
SELECT kokcd, kokkj, kokpst, addr1, addr2, addr3, addr4, kokrya, gyocd, kokkn, daikj, daikn, daiyak, daitel FROM m_kokyaku WHERE kokcd = :kokcd
