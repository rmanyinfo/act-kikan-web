-- No.9 サポートサービス入力：サービスの品（現行 cmbService_TextChanged・Read_Oguti：m_bihinkyotu を大・中・小分類で）
-- 2026-12-03 古屋さん依頼「予約の残り No.9 サポートサービス入力」
SELECT * FROM m_bihinkyotu WHERE daibun = :dai AND chubun = :chu AND syobun = :syo ORDER BY chubun
