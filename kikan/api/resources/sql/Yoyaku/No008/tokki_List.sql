-- 特記事項の候補（現行 TokkiSelect の m_code_TokkiComboInit。並びは現行どおりコードの文字の順）
-- 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）特記事項」
SELECT m_code.cd AS cd, m_code.nihong AS nm
FROM m_code
WHERE m_code.cdsyu = 'TOKKI' AND suuji = 0
ORDER BY m_code.cd
