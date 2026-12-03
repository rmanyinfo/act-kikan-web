-- 延長の印を移す元（現行 SyosaiDispTouroku の m_eheya と予約状況の SELECT をそのまま。文字で埋め込んでいたのをバインドに）
-- 2026-12-03 古屋さん依頼「No.8 施設予約 区切り4（登録・新規作成）」
select J.taiymd ,e.sisecd,e.heyacd,e.eheyacd,J.men1 ,J.aen1 ,J.men2 ,J.aen2 ,J.men3 ,J.aen3
From m_eheya As e right Join f_yoyakujyokyo As J On
J.sisecd = e.sisecd  AND  J.heyacd = e.eheyacd AND  J.taiymd = :taiymd and
(J.men1 = 1 or J.aen1 = 1 or J.men2 = 1 or J.aen2 = 1 or J.men3 = 1 or J.aen3 = 1)
where e.sisecd = :sisecd and e.eheyacd = :eheyacd
