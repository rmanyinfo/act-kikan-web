-- 特記事項の名前（現行 m_code_TokkiGet）
-- 2026-12-03 古屋さん依頼「施設予約（No.8）区切り1（表示）」
SELECT nihong FROM m_code WHERE cdsyu = 'TOKKI' AND suuji = 0 AND cd = :cd
