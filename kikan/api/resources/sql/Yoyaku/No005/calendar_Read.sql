-- カレンダーマスタ（現行 FuncM_CALENDER_Read：施設コード 99 だけ、年月の順）
-- 2026-12-04 古屋さん依頼「台帳も作って」（No.5 予約台帳 区切り1）
SELECT * FROM m_calendar WHERE sisecd = '99' AND taiym >= :sym AND taiym <= :eym ORDER BY taiym
