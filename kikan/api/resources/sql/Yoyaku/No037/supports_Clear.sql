-- 発注書№取消（現行 suppHacyuClear：発注番号・発注日を 0 にする）
-- 2026-12-04 古屋さん依頼「サポート：No.37 サポートサービス発注」
UPDATE f_supports SET hacyuno = 0, hacymd = 0, rewymd = :rewymd WHERE ynendo = :ynendo AND yrenbn = :yrenbn AND suppno = :suppno
