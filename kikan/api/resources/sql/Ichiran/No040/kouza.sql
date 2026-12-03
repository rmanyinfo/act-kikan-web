-- 口座のコンボ（現行 InitComboBox。コード種別 NYUKOZ）
-- 2026-12-04 古屋さん依頼「サポート：No.40 サポートサービス収入確定・支払」
SELECT cd, nihong FROM m_code WHERE cdsyu = 'NYUKOZ' ORDER BY cd
