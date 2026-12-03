-- No.9 サポートサービス入力：サポート（現行 Read_f_Suports：f_supports_Read ＋ 予約番号、サポート通番の順）
-- 2026-12-03 古屋さん依頼「予約の残り No.9 サポートサービス入力」
SELECT * FROM f_supports WHERE ynendo = :ynendo AND yrenbn = :yrenbn ORDER BY suppno
