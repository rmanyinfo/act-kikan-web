-- No.9 サポートサービス入力：取消でない行のサービス料・手数料の合計（現行 Goukei：一覧の取消フラグ 0 の行を足す）
-- 2026-12-03 古屋さん依頼「予約の残り No.9 サポートサービス入力」
SELECT coalesce(sum(servgk), 0) AS servgk, coalesce(sum(tesugk), 0) AS tesugk
  FROM f_supports WHERE ynendo = :ynendo AND yrenbn = :yrenbn AND torflg = 0
