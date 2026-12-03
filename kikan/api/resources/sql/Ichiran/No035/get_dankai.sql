-- 現行リソース get_dankai.sql（予約段階のコンボ）をそのまま写した。2026-12-04 古屋さん依頼「一覧：No.35 予約宛名情報」
SELECT DISTINCT
 CD AS コード,
 NIHONG AS 段階名称
FROM m_code 
WHERE CDSYU = 'DANKAI'
AND CD <> '8'
ORDER BY CD;
