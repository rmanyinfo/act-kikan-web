-- カレンダマスタの1か月分（施設・対象年月）。現行 calMstRead（SQL を文字列で作っていた）
-- 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
SELECT * FROM m_calendar WHERE sisecd = :sisecd AND taiym = :taiym
