-- 施設マスタ（m_shisetu）を全件読む
-- 元：現行 Act.DBAccess m_shisetuSQL/m_shisetu_ReadList.sql（SELECT * FROM m_shisetu）。並びは施設コード順
-- 2026-12-01 古屋さん依頼（共通部品①：コード・施設・部屋マスタの読込）
SELECT * FROM m_shisetu ORDER BY sisecd
