-- 変更確認書を出したとき（現行 suppHenkoUp：変更日・更新日）
-- 2026-12-04 古屋さん依頼「サポート：No.37 サポートサービス発注」
UPDATE f_supports SET hahymd = :ymd, rewymd = :rewymd WHERE ynendo = :ynendo AND yrenbn = :yrenbn AND suppno = :suppno
