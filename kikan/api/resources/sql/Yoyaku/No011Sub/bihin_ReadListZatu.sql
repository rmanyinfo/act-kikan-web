-- 登録済みの雑収入（現行 Act.DBAccess の Resources\f_bihinyoyakuSQL\f_bihinyoyaku_ReadListZatu.sql）
-- 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）雑収入・設備備品」
SELECT * FROM f_bihinyoyaku 
WHERE daibun = '88' AND ynendo = :ynendo AND yrenbn = :yrenbn AND yoyeda = :yoyeda
ORDER BY daibun, chubun, syobun
