-- 予約のサポート（現行 f_supports_select に予約年度・予約連番の条件。並びはサポート通番）
-- 2026-12-04 古屋さん依頼「サポート：No.37 サポートサービス発注」
SELECT * FROM f_supports WHERE ynendo = :ynendo AND yrenbn = :yrenbn ORDER BY suppno
