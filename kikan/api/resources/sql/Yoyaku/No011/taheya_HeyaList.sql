-- 他部屋規制の「対象部屋」のコンボ（現行 SetSisetuName：m_heyaDAO.ReadHeyaList で施設の kaskbn = 0 の部屋。並びは施設・部屋）
-- Web版は、施設ごとに読み直さず、全部の施設の分をまとめて渡す
-- 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）他部屋規制」
SELECT sisecd, heyacd, heyanm FROM m_heya WHERE kaskbn = 0 ORDER BY sisecd, heyacd
