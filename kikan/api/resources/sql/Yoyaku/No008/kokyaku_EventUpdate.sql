-- イベント済みにしたときの顧客の利用終了日・次回利用日（現行 btnChkEvent_Click：顧客を読み、endymd・nexymd を変えて
-- m_kokyaku_Update で全部の列と違反を書き戻していた。ほかの列は読んだ値をそのまま書くだけなので、Web版はこの 2 つだけを書く）
-- 次の予約が無いとき（:nexymd が NULL）は次回利用日を変えない（現行どおり）
-- 2026-12-04 古屋さん依頼「No.8 施設予約の残り（イベント済み）」
UPDATE m_kokyaku SET endymd = :endymd, nexymd = COALESCE(CAST(:nexymd AS integer), nexymd)
WHERE kokcd = :kokcd
