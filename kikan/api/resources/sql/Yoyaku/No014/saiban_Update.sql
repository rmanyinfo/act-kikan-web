-- 採番管理の最終値の更新。現行 Act.DBAccess m_saibankanri_Update.sql と同じ
-- 2026-12-02 古屋さん依頼「No.14 顧客登録の残りを作る」
UPDATE m_saibankanri
   SET newno = :newno, rewymd = :rewymd
 WHERE saisyu = :saisyu
