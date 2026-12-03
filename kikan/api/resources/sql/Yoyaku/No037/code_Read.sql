-- サービス名（現行 m_code_ReadCD：コードだけで読み、コード種別は見ない。最初の 1 行）
-- 2026-12-04 古屋さん依頼「サポート：No.37 サポートサービス発注」
SELECT nihong FROM m_code WHERE cd = :cd LIMIT 1
