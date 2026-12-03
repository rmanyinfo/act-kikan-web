-- 顧客（現行 f_kokyaku_select.sql。文字を埋め込んでいたのをバインドに）
-- 2026-12-03 古屋さん依頼「お金：No.24 その他使用料」
SELECT kokcd, kokkj, kokpst, COALESCE(addr1, '') || COALESCE(addr2, '') || COALESCE(addr3, '') AS addr1, addr4 AS addr2 FROM m_kokyaku WHERE kokcd = :kokcd
