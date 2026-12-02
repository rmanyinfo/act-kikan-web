-- 顧客コード（現行 FuncKokcdGet：予約共通から）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り5（帳票）」
SELECT kokcd FROM f_yoyakukyotu WHERE ynendo = :ynendo AND yrenbn = :yrenbn
