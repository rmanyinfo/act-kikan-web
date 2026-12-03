-- 予約（現行 f_yoyaku_select.sql）：予約番号から顧客・催物名・開始日・終了日
-- 2026-12-03 古屋さん依頼「お金：No.24 その他使用料」
SELECT kokcd, kokkj, kokpst, COALESCE(addr1, '') || COALESCE(addr2, '') || COALESCE(addr3, '') AS addr1, addr4 AS addr2, moyonm, staymd, endymd
  FROM f_yoyakukyotu WHERE ynendo = :ynendo AND yrenbn = :yrenbn
