-- 入金番号の最終値の更新（現行 m_saibankanri_Update.sql）
-- 2026-12-02 古屋さん依頼「No.23 請求情報 区切り3（入金・取消入金）」
UPDATE m_saibankanri SET newno = :newno, rewymd = :rewymd WHERE saisyu = 'NYUNO'
