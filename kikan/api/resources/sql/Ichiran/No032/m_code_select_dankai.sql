-- 現行リソース m_code_select_dankai.sql をそのまま写した。2026-12-04 古屋さん依頼「一覧：No.32 予約状況一覧表」
SELECT
 cd as コード, 
 nihong as 段階
  FROM m_code
 WHERE cdsyu = 'DANKAI'
 AND cd <> '8'
 ORDER BY cd;

