-- カレンダ（現行 m_calendar_Read）
-- 2026-12-02 古屋さん依頼「料金計算の共通部分」
SELECT * FROM m_calendar WHERE sisecd = :sisecd AND taiym = :taiym
