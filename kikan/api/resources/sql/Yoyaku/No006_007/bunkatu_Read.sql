-- 分けた部屋（現行 No.11 subMemoAdd の m_bunkatuheya）
-- 2026-12-03 古屋さん依頼「予約の残り No.6・7 台帳メモ」
SELECT buncd01, buncd02, buncd03, buncd04, buncd05, buncd06, buncd07, buncd08, buncd09, buncd10,
       buncd11, buncd12, buncd13, buncd14, buncd15, buncd16, buncd17, buncd18, buncd19, buncd20,
       buncd21, buncd22, buncd23, buncd24, buncd25, buncd26, buncd27, buncd28, buncd29, buncd30
FROM m_bunkatuheya WHERE sisecd = :sisecd AND heyacd = :heyacd
