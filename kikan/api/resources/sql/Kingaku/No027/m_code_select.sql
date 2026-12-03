-- m_code_select（取消理由の選択肢。現行のリソースをそのまま写した）。2026-12-04 古屋さん依頼「お金：No.27 入金一覧表」
SELECT cd as コード, nihong as 取消理由 FROM m_code
WHERE cdsyu = 'TORIYU'
ORDER BY cd
