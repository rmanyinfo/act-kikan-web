-- 発注書を出したとき（現行 suppUp：発注番号・更新日・発注日）
-- 2026-12-04 古屋さん依頼「サポート：No.37 サポートサービス発注」
UPDATE f_supports SET hacyuno = :hacyuno, rewymd = :rewymd, hacymd = :hacymd WHERE ynendo = :ynendo AND yrenbn = :yrenbn AND suppno = :suppno
