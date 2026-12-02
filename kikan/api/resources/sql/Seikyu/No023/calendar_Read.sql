-- カレンダ（休館日の判定。現行 ModuleSyukubiHantei：施設コード 97）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り2b（請求書作成）」
SELECT * FROM m_calendar WHERE sisecd = :sisecd AND taiym = :taiym
