-- 発注書を出し直したとき（現行 suppUp：発注済の行は発注日を変えない）
-- 2026-12-04 古屋さん依頼「サポート：No.37 サポートサービス発注」
UPDATE f_supports SET hacyuno = :hacyuno, rewymd = :rewymd WHERE ynendo = :ynendo AND yrenbn = :yrenbn AND suppno = :suppno
