-- No.9 サポートサービス入力：サービス名（現行 Read_f_Suports：m_code をコードだけで引いて最初の行）
-- 2026-12-03 古屋さん依頼「予約の残り No.9 サポートサービス入力」
SELECT nihong FROM m_code WHERE cd = :cd LIMIT 1
