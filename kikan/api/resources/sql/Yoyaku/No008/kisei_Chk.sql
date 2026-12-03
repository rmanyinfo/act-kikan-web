-- 規制マスタに、その施設・部屋の行があるか（現行 施設予約の Resources\m_kisei_chk.sql。現行は行を読んで、あれば音注意を書く）
-- 2026-12-03 古屋さん依頼「No.8 施設予約 区切り4（登録・新規作成）」
SELECT * FROM m_kisei
WHERE msisecd = :sisecd AND mheyacd = :heyacd
