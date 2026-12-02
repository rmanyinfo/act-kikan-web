-- その予約番号がもう使われているか（採番した番号の重なりの確認。Web 版で足した）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り4（預り金）」
SELECT (SELECT count(*) FROM f_yoyakukyotu WHERE ynendo = :ynendo AND yrenbn = :yrenbn) + (SELECT count(*) FROM f_seikyu WHERE snendo = :ynendo2 AND srenbn = :yrenbn2) AS cnt
