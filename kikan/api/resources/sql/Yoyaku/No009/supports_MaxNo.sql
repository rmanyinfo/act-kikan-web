-- No.9 サポートサービス入力：いまのサポート通番の最大（追加する行の通番を決める）
-- 2026-12-03 古屋さん依頼「予約の残り No.9 サポートサービス入力」
SELECT coalesce(max(suppno), 0) AS n FROM f_supports WHERE ynendo = :ynendo AND yrenbn = :yrenbn
