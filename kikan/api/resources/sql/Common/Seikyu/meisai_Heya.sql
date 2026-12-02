-- 部屋マスタ（現行 m_heyaDAO.ReadHeya）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り2b（請求書作成）」：請求明細の組み立てに使う
SELECT * FROM m_heya WHERE sisecd = :sisecd AND heyacd = :heyacd
