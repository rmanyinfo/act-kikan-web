-- 現行 Act.DBAccess の Resources\m_Kisei\m_Kisei_ReadList.sql をそのまま写したもの（@名前 → :名前）
-- 2026-12-03 古屋さん依頼「No.8 施設予約 区切り4（登録・新規作成）」
SELECT * FROM m_Kisei
WHERE msisecd = :msisecd AND mheyacd = :mheyacd AND msiyouh = :msiyouh
