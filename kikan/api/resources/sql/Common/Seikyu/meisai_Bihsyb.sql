-- 備品種別の名前（現行 m_codeDAO.ReadCode BIHSYB。pass は読まない）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り2b（請求書作成）」：請求明細の組み立てに使う
SELECT nihong FROM m_code WHERE cdsyu = 'BIHSYB' AND cd = :cd
