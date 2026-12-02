-- 採番の最終値の更新（現行 m_saibankanri_Update.sql）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り4（預り金）」
UPDATE m_saibankanri SET newno = :newno, rewymd = :rewymd WHERE saisyu = :saisyu
